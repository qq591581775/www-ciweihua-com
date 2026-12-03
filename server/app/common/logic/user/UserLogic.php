<?php

declare(strict_types=1);

namespace app\common\logic\user;

use app\common\enum\StatusEnum;
use app\common\enum\TerminalEnum;
use app\common\model\user\User;
use app\common\model\user\UserGroupMap;
use app\common\model\user\UserToken;
use app\common\service\token\UserTokenService;
use think\facade\Db;

/**
 * 用户逻辑（后台：查询与状态维护）
 *
 * 分组不再落在 user 表上，统一走 user_group_map 关联表。
 * 页面仍按「一个人一个分组」展示与操作，关联表本身支持多对多，
 * 后续放开多选时不用再改数据结构。
 */
class UserLogic extends \app\BaseLogic
{
    /**
     * 用户列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params = []): array
    {
        $where = $this->buildWhere($params, [
            'id'          => 'int',
            'sn'          => 'like',
            'nickname'    => 'like',
            'username'    => 'like',
            'mobile'      => 'like',
            'email'       => 'like',
            'terminal'    => 'str',
            'status'      => 'str',
            'create_time' => 'time',
        ]);

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $query = User::where($where);
        $this->applyMapFilters($query, $params);

        $count = (clone $query)->count();
        $query = $query
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
        ;
        if ('id' !== $sortField) {
            $query->order('id', 'desc');
        }
        $lists = $query->append(['avatar_desc'])->hidden(['password'])->select()->toArray();

        $maps = $this->loadMaps(array_map('intval', array_column($lists, 'id')));
        foreach ($lists as &$item) {
            $item['terminal_desc'] = TerminalEnum::fromValue($item['terminal'] ?? null)?->label() ?? '';
            $this->decorateMaps($item, $maps);
        }
        unset($item);

        return [
            'lists' => $lists,
            'count' => $count,
        ];
    }

    /**
     * 用户详情
     *
     * @param int $userId
     * @return array
     */
    public function detail(int $userId): array
    {
        $user = User::where('id', $userId)
            ->append(['avatar_desc'])
            ->hidden(['password'])
            ->findOrEmpty()
        ;

        if ($user->isEmpty()) {
            return [];
        }

        $data = $user->toArray();

        $data['terminal_desc'] = TerminalEnum::fromValue($data['terminal'] ?? null)?->label() ?? '';
        $data['status_desc']  = StatusEnum::tryFrom((int) ($data['status'] ?? 0))?->desc() ?? '';
        $this->decorateMaps($data, $this->loadMaps([$userId]));

        return $data;
    }

    /**
     * 单字段更新（状态、分组）
     *
     * 分组一次只落一个：前端仍是单值下拉。
     *
     * @param array $params
     * @return array
     */
    public function update(array $params): array
    {
        $ids   = is_array($params['id']) ? array_values(array_map('intval', $params['id'])) : [(int) $params['id']];
        $field = (string) $params['update_field'];
        $value = $params['update_value'];

        if ('status' === $field) {
            User::whereIn('id', $ids)->update(['status' => (int) $value]);

            // 禁用要连令牌一起作废，改分组只是重新归类，不动登录态
            if (0 === (int) $value) {
                $this->expireTokens($ids);
            }

            return ['id' => $ids, 'updated' => true];
        }

        if ('group_id' === $field) {
            $groupId = (int) (is_array($value) ? ($value[0] ?? 0) : $value);
            $this->replaceGroup($ids, $groupId);

            return ['id' => $ids, 'updated' => true];
        }

        return ['id' => $ids, 'updated' => false];
    }

    /**
     * 按关联表字段过滤列表
     *
     * group_id 传 0 表示「未归属」；其余按关联表 EXISTS 过滤，
     * 不把关联表全量捞进内存再拼 IN。
     *
     * @param \think\db\Query $query
     * @param array           $params
     * @return void
     */
    protected function applyMapFilters(\think\db\Query $query, array $params): void
    {
        $map = [
            'group_id' => ['table' => 'user_group_map', 'field' => 'group_id'],
        ];

        foreach ($map as $param => $define) {
            $value = $params[$param] ?? '';
            if ('' === (string) $value) {
                continue;
            }

            $id    = (int) $value;
            $table = $define['table'];
            $field = $define['field'];
            if ($id > 0) {
                $query->whereRaw(
                    "EXISTS (SELECT 1 FROM {$table} m WHERE m.user_id = user.id AND m.{$field} = ?)",
                    [$id]
                );
                continue;
            }

            $query->whereRaw("NOT EXISTS (SELECT 1 FROM {$table} m WHERE m.user_id = user.id)");
        }
    }

    /**
     * 批量取用户的分组
     *
     * @param array $userIds
     * @return array
     */
    protected function loadMaps(array $userIds): array
    {
        if (empty($userIds)) {
            return ['groups' => []];
        }

        $groups = Db::name('user_group_map')
            ->alias('m')
            ->join('user_group g', 'g.id = m.group_id')
            ->whereIn('m.user_id', $userIds)
            ->field('m.user_id, m.group_id AS id, g.name')
            ->order('g.sort', 'desc')
            ->order('g.id', 'asc')
            ->select()
            ->toArray()
        ;

        return [
            'groups' => $this->groupByUser($groups),
        ];
    }

    /**
     * 按 user_id 归并关联行
     *
     * @param array $rows
     * @return array
     */
    protected function groupByUser(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['user_id']][] = $row;
        }

        return $result;
    }

    /**
     * 把关联表数据拍进列表 / 详情行
     *
     * @param array $item
     * @param array $maps
     * @return void
     */
    protected function decorateMaps(array &$item, array $maps): void
    {
        $userId = (int) ($item['id'] ?? 0);
        $groups = $maps['groups'][$userId] ?? [];

        $item['group_ids']  = array_map('intval', array_column($groups, 'id'));
        $item['group_name'] = implode('、', array_column($groups, 'name'));
    }

    /**
     * 替换用户分组；0 表示移出全部分组
     *
     * @param array $userIds
     * @param int   $groupId
     * @return void
     */
    protected function replaceGroup(array $userIds, int $groupId): void
    {
        Db::transaction(function () use ($userIds, $groupId): void {
            foreach ($userIds as $userId) {
                UserGroupMap::where('user_id', $userId)->delete();
                if ($groupId > 0) {
                    UserGroupMap::create(['user_id' => $userId, 'group_id' => $groupId]);
                }
            }
        });
    }

    /**
     * 让指定用户全部终端的已签发令牌立即失效
     *
     * 用户端 LoginMiddleware 只看令牌、不回查 user.status，所以禁用必须在这里
     * 把令牌一起作废，否则已登录的会话还能继续用（与 AdminLogic::edit 的停用口径一致）。
     *
     * @param array $userIds 用户 id 列表
     * @return void
     */
    protected function expireTokens(array $userIds): void
    {
        if (empty($userIds)) {
            return;
        }

        $tokens = UserToken::whereIn('user_id', $userIds)->column('token');
        foreach ($tokens as $token) {
            UserTokenService::expireToken($token);
        }
    }

}
