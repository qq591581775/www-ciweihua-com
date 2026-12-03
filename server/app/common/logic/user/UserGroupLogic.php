<?php

declare(strict_types=1);

namespace app\common\logic\user;

use app\BaseLogic;
use app\common\enum\StatusEnum;
use app\common\exception\BusinessException;
use app\common\model\user\User;
use app\common\model\user\UserGroup;
use app\common\model\user\UserGroupMap;

/**
 * 用户分组逻辑（后台：分组字典维护）
 */
class UserGroupLogic extends BaseLogic
{
    /**
     * 分组汇总（不受列表筛选影响）
     *
     * @return array
     */
    public static function stat(): array
    {
        $total   = UserGroup::count();
        $enabled = UserGroup::where('status', StatusEnum::ENABLED->value)->count();

        // 有人的分组数：删分组要先移人，这个数直接告诉管理员几个分组动得动；
        // 口径与 UserGroupLogic::delete 一致，关联表里有行即算有人
        $occupied = count(array_unique(UserGroupMap::column('group_id')));

        return [
            'total'    => $total,
            'enabled'  => $enabled,
            'disabled' => $total - $enabled,
            'occupied' => $occupied,
            'users'    => User::count(),
        ];
    }

    /**
     * 分组列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params = []): array
    {
        $where = $this->buildWhere($params, [
            'id'          => 'int',
            'name'        => 'like',
            'remark'      => 'like',
            'status'      => 'str',
            'sort'        => 'between',
            'create_time' => 'time',
            'update_time' => 'time',
        ]);

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $query = UserGroup::where($where);

        $count = (clone $query)->count();
        $lists = $query
            ->append(['status_desc'])
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->select()
            ->toArray()
        ;

        // 人数与删除护栏口径一致，两处都按关联表行数判断，
        // 否则会出现「用户数显示 0、点删除却说仍有用户」
        $groupIds   = array_column($lists, 'id');
        $userCounts = empty($groupIds) ? [] : UserGroupMap::whereIn('group_id', $groupIds)
            ->field('group_id, COUNT(*) AS num')
            ->group('group_id')
            ->select()
            ->column('num', 'group_id')
        ;

        foreach ($lists as &$item) {
            $item['user_count'] = (int) ($userCounts[$item['id']] ?? 0);
        }
        unset($item);

        return [
            'lists' => $lists,
            'count' => $count,
        ];
    }

    /**
     * 分组详情
     *
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        $group = UserGroup::findOrEmpty((int) $params['id']);
        if ($group->isEmpty()) {
            return [];
        }

        $data               = $group->append(['status_desc'])->toArray();
        $data['user_count'] = UserGroupMap::where('group_id', (int) $group->id)->count();

        return $data;
    }

    /**
     * 新增分组
     *
     * @param array $params
     * @return array
     */
    public static function add(array $params): array
    {
        $group = UserGroup::create([
            'name'   => $params['name'],
            'sort'   => (int) ($params['sort'] ?? 0),
            'status' => (int) $params['status'],
            'remark' => $params['remark'] ?? '',
        ]);

        return ['id' => (int) $group->id];
    }

    /**
     * 编辑分组
     *
     * @param array $params
     * @return bool
     */
    public static function edit(array $params): bool
    {
        $group = UserGroup::findOrEmpty((int) $params['id']);
        if ($group->isEmpty()) {
            throw new BusinessException('分组不存在');
        }

        $group->save([
            'name'   => $params['name'],
            'sort'   => (int) ($params['sort'] ?? 0),
            'status' => (int) $params['status'],
            'remark' => $params['remark'] ?? '',
        ]);

        return true;
    }

    /**
     * 删除分组（物理删除）
     *
     * 分组是用户身上的外键，删掉还有人的分组会让列表出现空归属，
     * 所以先拦下来让管理员把人移走。
     *
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) $params['id'])));

        // 关联表里有行即算占用，判占用口径与 stat/user_count 保持一致
        $used = UserGroupMap::whereIn('group_id', $ids)->distinct(true)->column('group_id');
        if (!empty($used)) {
            $names = UserGroup::whereIn('id', $used)->column('name');
            throw new BusinessException('分组「' . implode('、', array_filter($names)) . '」下仍有用户，请先移走再删除');
        }

        UserGroup::destroy($ids);

        return true;
    }

    /**
     * 单字段更新（名称、排序、状态、备注）
     *
     * @param array $params
     * @return array
     */
    public function update(array $params): array
    {
        $ids = is_array($params['id']) ? $params['id'] : [$params['id']];

        UserGroup::whereIn('id', $ids)->update([
            $params['update_field'] => $params['update_value'],
        ]);

        return ['id' => $ids, 'updated' => true];
    }

    /**
     * 全部分组（用户列表的筛选与行内下拉用）
     *
     * 停用分组也要返回：用户可能正挂在一个后来停用的分组上，
     * 下拉里没有这一项就显示成空白，管理员看不出这个人属于哪组。
     * 前端把 status=0 的选项置灰，选不了但看得见。
     *
     * @return array
     */
    public static function all(): array
    {
        return UserGroup::order(['sort' => 'desc', 'id' => 'asc'])
            ->field(['id', 'name', 'status'])
            ->append(['status_desc'])
            ->select()
            ->toArray()
        ;
    }
}
