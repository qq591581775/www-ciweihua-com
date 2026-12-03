<?php

declare(strict_types=1);

namespace app\common\logic\user;

use app\BaseLogic;
use app\common\enum\TerminalEnum;
use app\common\exception\BusinessException;
use app\common\model\user\User;
use app\common\model\user\UserLog;
use app\common\service\token\UserAgentService;

/**
 * 用户日志逻辑（后台查看 / 删除，注册、登录、退出、找回密码时写入）
 */
class UserLogLogic extends BaseLogic
{
    /** 列表/详情关联带出的用户列：整行 user 会把密码哈希一起塞进响应，界面只用用户名 */
    protected const USER_FIELDS = ['id', 'username'];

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
            'user_id'     => 'int',
            'nickname'    => 'like',
            'sn'          => 'like',
            'type'        => 'int',
            'terminal'    => 'string',
            'ip'          => 'like',
            'create_time' => 'time',
        ]);
        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        // 「用户」框一个顶原先两个（用户ID / 用户名）：关键词同时命中 用户ID（纯数字才精确）/用户名/手机号/昵称
        $query = $this->applyUserKeyword(
            UserLog::where($where),
            trim((string) ($params['user_name'] ?? ''))
        );

        $count = (clone $query)->count();
        $lists = $query
            ->with(['user' => fn ($q) => $q->field(self::USER_FIELDS)])
            ->append(['type_desc', 'type_color', 'terminal_desc', 'terminal_color'])
            ->order($sortField, $sortOrder)
            ->page($pageNo, $pageSize)
            ->select()
            ->toArray();

        // 日志表存用户名快照；老数据没有快照时再用关联补齐，用户被删后仍保留可查的名字
        foreach ($lists as &$item) {
            if (empty($item['username'])) {
                $item['username'] = $item['user']['username'] ?? '';
            }
        }
        unset($item);

        return [
            'lists' => $lists,
            'count' => $count,
        ];
    }

    /**
     * 「用户」关键词：EXISTS 半连接，避免先捞一批用户ID再拼 IN
     *
     * 与登录设备、用户财务同一套写法；已删除（物理删除）的用户不在关联里，
     * 命中关键词也查不出来，这是「按当前在册用户找人」的口径。
     * 要找已注销用户的历史日志，用「昵称 / SN」两栏按快照查。
     *
     * @param \think\db\Query $query
     * @param string          $kw
     * @return \think\db\Query
     */
    protected function applyUserKeyword(\think\db\Query $query, string $kw): \think\db\Query
    {
        if ('' === $kw) {
            return $query;
        }

        $like  = '%' . $kw . '%';
        $conds = ['u.username LIKE ?', 'u.mobile LIKE ?', 'u.nickname LIKE ?'];
        $binds = [$like, $like, $like];
        if (ctype_digit($kw)) {
            $conds[] = 'u.id = ?';
            $binds[] = (int) $kw;
        }

        return $query->whereRaw('EXISTS (SELECT 1 FROM user u WHERE u.id = user_log.user_id AND ('
            . implode(' OR ', $conds) . '))', $binds);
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
        $row = UserLog::with(['user' => fn ($q) => $q->field(self::USER_FIELDS)])
            ->where('id', $id)
            ->append(['type_desc', 'type_color', 'terminal_desc', 'terminal_color'])
            ->find();
        if (null === $row) {
            throw new BusinessException('日志不存在');
        }

        return $row->toArray();
    }

    /**
     * 我的日志（仅本人，用户端只读）
     *
     * 支持按 事件类型(type) / 终端(terminal) / 操作时间(create_time_start、create_time_end) 筛选，
     * 口径与后台 lists() 一致。归属本人恒定，筛选条件越不过这道范围；固定按时间倒序，不接受外部排序字段。
     *
     * @param int   $userId 当前登录用户ID（来自令牌，不取请求入参）
     * @param array $params 分页与筛选参数
     * @return array
     */
    public function mine(int $userId, array $params = []): array
    {
        $where = $this->buildWhere($params, [
            'type'        => 'int',
            'terminal'    => 'string',
            'create_time' => 'time',
        ]);
        $where[] = ['user_id', '=', $userId];

        [$pageNo, $pageSize] = $this->buildParams($params);

        $query = UserLog::where($where);
        $count = (clone $query)->count();
        $lists = $query
            ->append(['type_desc', 'type_color', 'terminal_desc', 'terminal_color'])
            ->page($pageNo, $pageSize)
            ->order('create_time', 'desc')
            ->select()
            ->toArray();

        return [
            'lists'     => $lists,
            'count'     => $count,
            'page_no'   => $pageNo,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 写入一条用户日志（注册 / 登录 / 退出 / 找回密码时调用）
     *
     * 用户名、昵称与 SN 都是快照，用户改名或注销后日志仍可读；缺省且给了 user_id 时回查一次补齐。
     * browser 复用登录设备那套 User-Agent 解析，两端同源。整段兜住异常，写日志失败绝不影响用户流程。
     *
     * @param int        $type     事件类型（UserLogTypeEnum）
     * @param int        $userId   用户ID
     * @param string     $terminal 终端：TerminalEnum 的英文值
     * @param string     $nickname 昵称快照（可空，空则回查）
     * @param string     $sn       SN 快照（可空，空则回查）
     * @param string     $username 用户名快照（可空，空则回查）
     * @return void
     */
    public static function record(int $type, int $userId, int|string $terminal, string $nickname = '', string $sn = '', string $username = ''): void
    {
        try {
            // 任一快照缺失都回查一次：登录/注册调用方只传了昵称与 SN，
            // 如果只在「三个都为空」时回查，username 会一直是空串。
            if ($userId > 0 && ('' === $nickname || '' === $sn || '' === $username)) {
                $user = User::where('id', $userId)->field('username,nickname,sn')->findOrEmpty();
                if (!$user->isEmpty()) {
                    $username = '' === $username ? (string) $user->username : $username;
                    $nickname = '' === $nickname ? (string) $user->nickname : $nickname;
                    $sn       = '' === $sn ? (string) $user->sn : $sn;
                }
            }

            UserLog::create([
                'user_id'  => $userId,
                'username' => mb_substr($username, 0, 50),
                'nickname' => mb_substr($nickname, 0, 32),
                'sn'       => mb_substr($sn, 0, 32),
                'type'     => $type,
                'terminal' => TerminalEnum::normalize($terminal) ?? TerminalEnum::WEB->value,
                'browser'  => mb_substr(UserAgentService::parse((string) request()->header('user-agent')), 0, 255),
                'ip'       => mb_substr((string) request()->ip(), 0, 45),
            ]);
        } catch (\Throwable $e) {
            // 写日志失败不影响用户流程，静默吞掉
        }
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
        UserLog::destroy($ids);

        return true;
    }

    /**
     * 清空日志
     *
     * @return bool
     */
    public static function clear(): bool
    {
        UserLog::where('id', '>', 0)->delete();

        return true;
    }
}
