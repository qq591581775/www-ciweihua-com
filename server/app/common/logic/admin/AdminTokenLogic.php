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
    // 界面只用得上昵称与用户名
    protected const ADMIN_FIELDS = ['id', 'nickname', 'username'];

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

        // 管理员关键词：纯数字时同时命中管理员ID
        $adminKeyword = trim((string) ($params['admin_name'] ?? ''));
        if ('' !== $adminKeyword) {
            $like     = '%' . $adminKeyword . '%';
            $adminIds = Admin::where(function ($q) use ($like, $adminKeyword) {
                $q->where('nickname', 'like', $like)
                ;
                if (ctype_digit($adminKeyword)) {
                    $q->whereOr('id', (int) $adminKeyword);
                }
            })->column('id');
            $where[] = ['admin_id', 'in', $adminIds ?: [0]];
        }

        // 快捷关键词：匹配管理员昵称（含纯数字命中管理员ID）或令牌
        $keyword = trim((string) ($params['keyword'] ?? ''));
        if ('' !== $keyword) {
            $like     = '%' . $keyword . '%';
            $adminIds = Admin::where(function ($q) use ($like, $keyword) {
                $q->where('nickname', 'like', $like);
                if (ctype_digit($keyword)) {
                    $q->whereOr('id', (int) $keyword);
                }
            })->column('id');
            $where[] = function ($q) use ($like, $adminIds) {
                $q->where('token', 'like', $like)
                    ->whereOr('admin_id', 'in', $adminIds ?: [0])
                ;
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

        // 令牌表不存管理员姓名，这里从关联拍平一份，供后台列表与导出直接取用
        foreach ($lists as &$item) {
            $item['admin_name']     = $item['admin']['nickname'] ?? '';
            $item['admin_username'] = $item['admin']['username'] ?? '';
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
        return AdminToken::with(['admin' => fn ($q) => $q->field(self::ADMIN_FIELDS)])
            ->where('id', $params['id'])
            ->append(['terminal_desc', 'terminal_color', 'is_valid', 'status_desc', 'status_color'])
            ->findOrEmpty()
            ->toArray()
        ;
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
        $expireTime = datetime(time() + Config::get('site.admin_token.expire_duration'));

        // 同一账号在同一终端允许多个会话并存：每次登录新发一条记录，不覆盖、不删除旧串，
        // 两个浏览器（或多台设备）登录同一账号时各持一枚 token，互不顶下线。
        // 只顺带清理该账号已过期的记录，避免令牌表无限增长
        AdminToken::where('admin_id', $adminId)
            ->where('expire_time', '<=', datetime())
            ->delete();

        $adminSession = AdminToken::create([
            'admin_id'    => $adminId,
            'terminal'    => $terminal,
            'token'       => create_token($adminId),
            'expire_time' => $expireTime,
        ]);

        return (new AdminTokenCache())->setAdminInfo($adminSession->token);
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
        $adminSession->expire_time = datetime(time() + Config::get('site.admin_token.expire_duration'));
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
