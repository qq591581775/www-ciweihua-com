<?php

namespace app\common\logic\admin;

use app\BaseLogic;
use app\common\cache\admin\AdminTokenCache;
use app\common\enum\TerminalEnum;
use app\common\model\admin\Admin;
use app\common\model\admin\AdminToken;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Config;

/**
 * 管理员登录令牌
 */
class AdminTokenLogic extends BaseLogic
{
    // 列表/详情关联带出的管理员列：整行 admin 会把 password 哈希等 12 列一起塞进响应，
    // 界面只用得上用户名
    protected const ADMIN_FIELDS = ['id', 'username'];

    /**
     * 令牌列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params): array
    {
        $where = $this->buildWhere($params, [
            'id'          => 'int',
            'admin_id'    => 'int',
            'token'       => 'like',
            'terminal'    => 'string',
            'update_time' => 'time',
            'expire_time' => 'time',
        ]);
        if ('1' === (string) ($params['is_valid'] ?? '')) {
            $where[] = ['expire_time', '>', datetime()];
        } elseif ('0' === (string) ($params['is_valid'] ?? '')) {
            $where[] = ['expire_time', '<=', datetime()];
        }

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        // 管理员关键词：命中行内用户名快照（管理员已删除也能搜到），纯数字时同时命中管理员ID
        $adminKeyword = trim((string) ($params['admin_name'] ?? ''));
        if ('' !== $adminKeyword) {
            $like    = '%' . $adminKeyword . '%';
            $where[] = function ($q) use ($like, $adminKeyword) {
                $q->where('username', 'like', $like);
                if (ctype_digit($adminKeyword)) {
                    $q->whereOr('admin_id', (int) $adminKeyword);
                }
            };
        }

        // 快捷关键词：匹配令牌或管理员用户名快照（含纯数字命中管理员ID）
        $keyword = trim((string) ($params['keyword'] ?? ''));
        if ('' !== $keyword) {
            $like    = '%' . $keyword . '%';
            $where[] = function ($q) use ($like, $keyword) {
                $q->where('token', 'like', $like)->whereOr('username', 'like', $like);
                if (ctype_digit($keyword)) {
                    $q->whereOr('admin_id', (int) $keyword);
                }
            };
        }

        $query = AdminToken::where($where);
        $count = (clone $query)->count();
        $lists = $query
            ->with(['admin' => fn ($q) => $q->field(self::ADMIN_FIELDS)])
            ->append(['terminal_desc', 'terminal_color', 'is_valid', 'status_desc', 'status_color'])
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->select()
            ->toArray()
        ;

        // 用户名以行内快照为准（管理员被删除后仍可读），快照为空才回落关联
        foreach ($lists as &$item) {
            $name = (string) ($item['username'] ?? '');
            if ('' === $name) {
                $name = (string) ($item['admin']['username'] ?? '');
            }
            $item['admin_name']     = $name;
            $item['admin_username'] = $name;
            unset($item['admin']);
        }
        unset($item);

        return [
            'lists'     => $lists,
            'count'     => $count,
        ];
    }

    /**
     * 令牌详情
     *
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        $data = AdminToken::with(['admin' => fn ($q) => $q->field(self::ADMIN_FIELDS)])
            ->where('id', $params['id'])
            ->append(['terminal_desc', 'terminal_color', 'is_valid', 'status_desc', 'status_color'])
            ->findOrEmpty()
            ->toArray()
        ;

        // 与列表一致：快照优先，回落关联
        $name = (string) ($data['username'] ?? '');
        if ('' === $name) {
            $name = (string) ($data['admin']['username'] ?? '');
        }
        $data['admin_name']     = $name;
        $data['admin_username'] = $name;

        return $data;
    }

    /**
     * 删除令牌并使其失效（支持批量，逐条清登录缓存）
     *
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        $ids = is_array($params['id']) ? $params['id'] : [$params['id']];
        foreach ($ids as $id) {
            $token = AdminToken::findOrEmpty($id);
            if ($token->isEmpty()) {
                continue;
            }
            (new AdminTokenCache())->deleteAdminInfo($token->token);
            $token->delete();
        }

        return true;
    }

    /**
     * 设置或更新管理员 token
     *
     * @param int|string $adminId  管理员 ID
     * @param string     $terminal 终端：TerminalEnum 的英文值
     * @return array|false|mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public static function setToken($adminId, $terminal)
    {
        $terminal = TerminalEnum::normalize($terminal) ?? TerminalEnum::ADMIN->value;
        // 站点配置未初始化（CLI / 单元测试 / 新库首启）时给 7 天兜底，
        // 否则过期时间会落成「现在」，刚签发的令牌立刻失效
        $expireTime = datetime(time() + self::expireDuration());

        // 同一账号在同一终端允许多个会话并存：每次登录新发一条记录，不覆盖、不删除旧串，
        // 两个浏览器（或多台设备）登录同一账号时各持一枚 token，互不顶下线。
        // 只顺带清理该账号已过期的记录，避免令牌表无限增长
        AdminToken::where('admin_id', $adminId)
            ->where('expire_time', '<=', datetime())
            ->delete();

        $adminSession = AdminToken::create([
            'admin_id'    => $adminId,
            // 用户名快照：管理员被删除后，设备列表仍能显示是谁登录过
            'username'    => (string) Admin::where('id', $adminId)->value('username'),
            'terminal'    => $terminal,
            'token'       => create_token($adminId),
            'expire_time' => $expireTime,
        ]);

        return (new AdminTokenCache())->setAdminInfo($adminSession->token);
    }

    /**
     * 令牌有效期（秒），站点配置缺失时回落 7 天
     *
     * @return int
     */
    protected static function expireDuration(): int
    {
        return (int) Config::get('site.admin_token.expire_duration') ?: 604800;
    }

    /**
     * 延长 token 过期时间
     *
     * @param mixed $token
     * @return array|false|mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public static function overtimeToken($token)
    {
        $adminSession = AdminToken::where('token', '=', $token)->findOrEmpty();
        if ($adminSession->isEmpty()) {
            return false;
        }
        // 延长 token 过期时间
        $adminSession->expire_time = datetime(time() + self::expireDuration());
        $adminSession->save();

        return (new AdminTokenCache())->setAdminInfo($adminSession->token);
    }

    /**
     * 设置 token 为过期
     *
     * @param mixed $token
     * @return bool
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public static function expireToken($token)
    {
        $adminSession = AdminToken::where('token', '=', $token)->findOrEmpty();
        if ($adminSession->isEmpty()) {
            return false;
        }

        $adminSession->expire_time = datetime();
        $adminSession->save();

        return (new AdminTokenCache())->deleteAdminInfo($token);
    }
}
