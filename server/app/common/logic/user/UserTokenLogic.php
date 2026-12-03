<?php

namespace app\common\logic\user;

use app\BaseLogic;
use app\common\cache\user\UserTokenCache;
use app\common\exception\BusinessException;
use app\common\model\user\UserToken;

/**
 * 用户登录令牌
 */
class UserTokenLogic extends BaseLogic
{
    // 列表/详情关联带出的用户列：整行 user 会把 password 哈希等 20 列一起塞进响应，界面只用用户名
    // （id 是指定关联必需的，归属另有 user_id）
    protected const USER_FIELDS = ['id', 'username'];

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

        // 「用户」框一个顶原先两个：关键词同时命中 用户ID（纯数字才精确）/用户名/手机号/昵称
        $query = $this->applyUserKeyword(
            UserToken::where($where),
            trim((string) ($params['user_name'] ?? ''))
        );

        $count = (clone $query)->count();
        $lists = $query
            ->with(['user' => fn($q) => $q->field(self::USER_FIELDS)])
            ->append(['terminal_desc', 'terminal_color', 'is_valid', 'status_desc', 'status_color'])
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->select()
            ->toArray()
        ;

        // 令牌表不存用户名，这里从关联拍平一份，供后台列表与导出直接取用
        foreach ($lists as &$item) {
            $item['username'] = $item['user']['username'] ?? '';
        }
        unset($item);

        return [
            'lists' => $lists,
            'count' => $count,
        ];
    }

    /**
     * 「用户」关键词：用 EXISTS 半连接，而不是先查出命中的用户ID再拼 IN —— 用户表十几万行，
     *
     * 关键词稍宽就会踩两个坑：命中几万条时 MySQL 报 1390 占位符过多，
     * 命中全表时在 PHP 侧拼 IN 列表直接撑爆内存。EXISTS 走子查询，峰值内存只有几 M。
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

        return $query->whereRaw('EXISTS (SELECT 1 FROM user u WHERE u.id = user_token.user_id AND ('
            . implode(' OR ', $conds) . '))', $binds);
    }

    /**
     * 令牌详情
     *
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        $item = UserToken::with(['user' => fn($q) => $q->field(self::USER_FIELDS)])
            ->where('id', $params['id'])
            ->append(['terminal_desc', 'terminal_color', 'is_valid', 'status_desc', 'status_color'])
            ->findOrEmpty()
            ->toArray()
        ;

        return $item;
    }

    /**
     * 我的登录设备（仅本人，不下发令牌原文）
     *
     * 支持按 终端(terminal) / 最近活跃时间(update_time_start、update_time_end) /
     * 状态(is_valid：1 有效、0 已过期，按 expire_time 与当前时间比较) 筛选，口径与后台 lists() 一致。
     *
     * @param int    $userId
     * @param string $currentToken
     * @param array  $params 分页与筛选参数
     * @return array
     */
    public function mine(int $userId, string $currentToken, array $params = []): array
    {
        $where   = $this->buildWhere($params, [
            'terminal'    => 'string',
            'update_time' => 'time',
        ]);
        if ('1' === (string) ($params['is_valid'] ?? '')) {
            $where[] = ['expire_time', '>', datetime()];
        } elseif ('0' === (string) ($params['is_valid'] ?? '')) {
            $where[] = ['expire_time', '<=', datetime()];
        }
        // 归属本人恒定，筛选条件不能越过这道范围
        $where[] = ['user_id', '=', $userId];

        [$pageNo, $pageSize] = $this->buildParams($params);

        // 设备固定按最近活跃倒序，不接受外部排序字段
        $query = UserToken::where($where);
        $count = (clone $query)->count();
        $lists = $query
            ->append(['terminal_desc', 'terminal_color', 'is_valid', 'status_desc', 'status_color'])
            ->page($pageNo, $pageSize)
            ->order('update_time', 'desc')
            ->select()
            ->toArray()
        ;

        foreach ($lists as &$item) {
            $item['is_current'] = ((string) $item['token'] === $currentToken) ? 1 : 0;
            unset($item['token']);
        }
        unset($item);

        return [
            'lists'     => $lists,
            'count'     => $count,
            'page_no'   => $pageNo,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 下线自己的某台设备（禁止下掉当前正在使用的令牌，否则会把用户自己踢下线）
     *
     * @param int    $userId
     * @param int    $id
     * @param string $currentToken
     * @return bool
     */
    public static function removeOwn(int $userId, int $id, string $currentToken): bool
    {
        $token = UserToken::where(['id' => $id, 'user_id' => $userId])->findOrEmpty();
        if ($token->isEmpty()) {
            throw new BusinessException('设备不存在');
        }
        if ((string) $token->token === $currentToken) {
            throw new BusinessException('不能下线当前设备');
        }
        (new UserTokenCache())->deleteUserInfo((string) $token->token);
        $token->delete();

        return true;
    }

    /**
     * 删除令牌并使其失效
     *
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        $ids = is_array($params['id']) ? $params['id'] : [$params['id']];
        foreach ($ids as $id) {
            $token = UserToken::findOrEmpty($id);
            if ($token->isEmpty()) {
                continue;
            }
            (new UserTokenCache())->deleteUserInfo($token->token);
            $token->delete();
        }

        return true;
    }
}
