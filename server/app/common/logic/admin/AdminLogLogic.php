<?php

declare(strict_types=1);

namespace app\common\logic\admin;

use app\BaseLogic;
use app\common\enum\TerminalEnum;
use app\common\exception\BusinessException;
use app\common\model\admin\Admin;
use app\common\model\admin\AdminLog;

/**
 * 管理员操作日志逻辑（后台查看 / 删除，写入来自中间件与登录逻辑）
 */
class AdminLogLogic extends BaseLogic
{
    /** 命中的请求参数键按此正则打码，绝不落库（口令/密钥/令牌） */
    private const SECRET_PATTERN = '/password|secret|token|private_key|access_key/i';

    /** 列表/详情关联带出的管理员列：整行 admin 会把 password 哈希等列一起塞进响应，界面只用得上这几栏 */
    private const ADMIN_FIELDS = ['id', 'username'];

    /**
     * 记录一条后台登录日志（成功与失败都记）
     *
     * 登录走免登录动作、失败时还没有登录态，AdminLogMiddleware 在认证链末尾、
     * 其 catch 接不到控制器抛出的业务异常，故登录日志由登录逻辑显式调用本方法。
     * 口令在 params 里打码；成功只落「登录成功」四字，绝不把返回里的 token 写进库。
     *
     * @param Admin|null $admin   命中的管理员（账号不存在时为 null）
     * @param bool       $success 是否登录成功
     * @param string     $message 失败原因（成功时忽略）
     * @return void
     */
    public static function recordLogin(?Admin $admin, bool $success, string $message = ''): void
    {
        try {
            self::record([
                'admin_id'   => $admin ? (int) $admin->id : 0,
                'terminal'   => self::terminalFromRequest(),
                'action'     => '账号密码登录',
                'url'        => self::requestUri(),
                'params'     => self::clip(self::safeJson(self::maskParams((array) request()->post()))),
                'result'     => $success ? '登录成功' : self::clip($message),
                'ip'         => mb_substr((string) request()->ip(), 0, 45),
            ]);
        } catch (\Throwable $e) {
            // 写日志失败绝不能影响登录本身
        }
    }

    /**
     * 记录一条后台退出登录日志
     *
     * 退出走认证链（有 adminInfo），但同登录一样由登录逻辑显式调用，
     * 保证退出结果（含 token 已销毁）能反映到日志里。
     *
     * @param array $adminInfo 登录态（admin_id）
     * @param bool  $success   是否退出成功
     * @return void
     */
    public static function recordLogout(array $adminInfo, bool $success): void
    {
        try {
            self::record([
                'admin_id'   => (int) ($adminInfo['admin_id'] ?? 0),
                'terminal'   => self::terminalFromAdminInfo($adminInfo),
                'action'     => '退出登录',
                'url'        => self::requestUri(),
                'params'     => self::clip(self::safeJson(self::maskParams((array) request()->post()))),
                'result'     => $success ? '退出成功' : '退出失败',
                'ip'         => mb_substr((string) request()->ip(), 0, 45),
            ]);
        } catch (\Throwable $e) {
            // 写日志失败绝不能影响退出本身
        }
    }

    /**
     * 登录请求实际使用的终端（取登录入参 terminal）
     *
     * 登录失败时还没有 adminInfo，只能以请求参数为准；缺省与后台登录一致，按平台后台处理。
     *
     * @return string
     */
    private static function terminalFromRequest(): string
    {
        return TerminalEnum::fromValue(request()->post('terminal'))?->value
            ?? TerminalEnum::ADMIN->value;
    }

    /**
     * 从登录态取终端（admin_token.terminal 已是英文枚举值）
     *
     * 后台日志只写 TerminalEnum 的英文终端值，便于后台直接展示。
     * 历史令牌没有 terminal 时回落平台后台。
     *
     * @param array $adminInfo
     * @return string
     */
    public static function terminalFromAdminInfo(array $adminInfo): string
    {
        return TerminalEnum::fromValue($adminInfo['terminal'] ?? null)?->value
            ?? TerminalEnum::ADMIN->value;
    }

    /**
     * 日志列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params): array
    {
        $where = $this->buildWhere($params, [
            'id'          => 'int',
            'admin_id'    => 'int',
            'action'      => 'like',
            'url'         => 'like',
            'ip'          => 'like',
            'create_time' => 'time',
        ]);

        // 快捷关键词：匹配操作名称 / 访问链接 / IP
        $keyword = trim((string) ($params['keyword'] ?? ''));
        if ('' !== $keyword) {
            $like    = '%' . $keyword . '%';
            $where[] = function ($q) use ($like) {
                $q->where('action', 'like', $like)
                    ->whereOr('url', 'like', $like)
                    ->whereOr('ip', 'like', $like)
                ;
            };
        }

        // 管理员关键词：命中行内用户名快照（管理员已删除也能搜到），
        // 纯数字同时命中管理员ID，手机号仍按 admin 表现查一次补 id
        $adminKeyword = trim((string) ($params['admin_keyword'] ?? ''));
        if ('' !== $adminKeyword) {
            $like             = '%' . $adminKeyword . '%';
            $adminIdsByMobile = Admin::where('mobile', 'like', $like)->column('id');
            $where[]          = function ($q) use ($like, $adminKeyword, $adminIdsByMobile) {
                $q->where('username', 'like', $like);
                if (ctype_digit($adminKeyword)) {
                    $q->whereOr('admin_id', (int) $adminKeyword);
                }
                if ($adminIdsByMobile) {
                    $q->whereOr('admin_id', 'in', $adminIdsByMobile);
                }
            };
        }
        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = AdminLog::where($where)->count();
        $lists = AdminLog::where($where)
            ->with(['admin' => fn ($q) => $q->field(self::ADMIN_FIELDS)])
            ->append(['terminal_desc', 'terminal_color'])
            ->order($sortField, $sortOrder)
            ->page($pageNo, $pageSize)
            ->select()
            ->toArray();

        // 用户名以行内快照为准（管理员被删除后仍可读），快照为空才回落关联；
        // 终端名称与配色由模型 getter 统一从 TerminalEnum 取，与设备列表完全一致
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
            'lists' => $lists,
            'count' => $count,
        ];
    }

    /**
     * 日志详情
     *
     * @param array $params
     * @return array
     */
    public function detail(array $params): array
    {
        $id  = (int) ($params['id'] ?? 0);
        $row = AdminLog::with(['admin' => fn ($q) => $q->field(self::ADMIN_FIELDS)])->find($id);
        if (null === $row) {
            throw new BusinessException('日志不存在');
        }

        $data = $row->append(['terminal_desc', 'terminal_color'])->toArray();
        $name = (string) ($data['username'] ?? '');
        if ('' === $name) {
            $name = (string) ($data['admin']['username'] ?? '');
        }
        $data['admin_name']     = $name;
        $data['admin_username'] = $name;
        unset($data['admin']);

        return $data;
    }

    /**
     * 写入一条操作日志（供写入中间件调用）
     *
     * @param array $data
     * @return bool
     */
    public static function record(array $data): bool
    {
        // 用户名快照：写入时定名，管理员后续改名或被删除都不影响这条历史记录
        $data['username'] = (string) ($data['username'] ?? '');
        if ('' === $data['username'] && (int) ($data['admin_id'] ?? 0) > 0) {
            $data['username'] = (string) Admin::where('id', (int) $data['admin_id'])->value('username');
        }

        AdminLog::create($data);

        return true;
    }

    /**
     * 递归打码敏感参数（口令 / 密钥 / 令牌绝不落库）
     *
     * @param array $params
     * @return array
     */
    public static function maskParams(array $params): array
    {
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                $params[$key] = self::maskParams($value);
                continue;
            }
            if (is_string($key) && 1 === preg_match(self::SECRET_PATTERN, $key)) {
                $params[$key] = '******';
            }
        }

        return $params;
    }

    /**
     * 数组转 JSON（保留中文）
     *
     * @param array $data
     * @return string
     */
    public static function safeJson(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    /**
     * 取不含域名的访问路径（path + query）
     *
     * @return string
     */
    public static function requestUri(): string
    {
        $full  = (string) request()->url(true);
        $path  = (string) (parse_url($full, PHP_URL_PATH) ?? '');
        $query = parse_url($full, PHP_URL_QUERY);
        $uri   = null === $query ? $path : $path . '?' . $query;

        return mb_substr($uri, 0, 600);
    }

    /**
     * 超长内容截断为占位 JSON，避免撑爆日志表
     *
     * @param string $content
     * @param int $max
     * @return string
     */
    public static function clip(string $content, int $max = 16000): string
    {
        if (mb_strlen($content) <= $max) {
            return $content;
        }

        return (string) json_encode(
            ['omitted' => 1, 'length' => mb_strlen($content)],
            JSON_UNESCAPED_UNICODE
        );
    }

    /**
     * 删除日志（支持单条与批量）
     *
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        $ids = is_array($params['id']) ? $params['id'] : [$params['id']];
        // 空参会落成 ['']，过滤掉才不会「一条没删中却报删除成功」
        $ids = array_filter(array_map('intval', $ids));
        if (empty($ids)) {
            throw new BusinessException('参数错误');
        }
        AdminLog::destroy($ids);

        return true;
    }

    /**
     * 清空日志
     *
     * @return bool
     */
    public static function clear(): bool
    {
        AdminLog::where('id', '>', 0)->delete();

        return true;
    }
}
