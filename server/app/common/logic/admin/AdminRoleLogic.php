<?php

namespace app\common\logic\admin;

use app\BaseLogic;
use app\common\cache\admin\AdminAuthCache;
use app\common\exception\BusinessException;
use app\common\model\admin\AdminMenuMap;
use app\common\model\admin\AdminRole;
use app\common\model\admin\AdminRoleMap;
use think\facade\Db;

/**
 * 角色逻辑
 */
class AdminRoleLogic extends BaseLogic
{
    /**
     * 角色列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params): array
    {
        $where = $this->buildWhere($params, [
            'id'     => 'int',
            'name'   => 'like',
            'desc'   => 'like',
            'pid'    => 'int',
            'status' => 'int',
            'create_time' => 'time',
        ]);

        // 快捷关键词：匹配角色名称或备注
        $keyword = trim((string) ($params['keyword'] ?? ''));
        if ('' !== $keyword) {
            $like    = '%' . $keyword . '%';
            $where[] = function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->whereOr('desc', 'like', $like)
                ;
            };
        }

        $order = ['id' => 'asc'];

        // 无筛选：整表转树，与菜单页口径一致
        if (empty($where)) {
            $lists = $this->decorate(
                AdminRole::order($order)->select()->toArray()
            );

            return [
                'lists' => linear_to_tree($lists, 'children'),
                'count' => AdminRole::count(),
            ];
        }

        $hitIds = AdminRole::where($where)->column('id');
        $count  = count($hitIds);
        if (empty($hitIds)) {
            return ['lists' => [], 'count' => 0];
        }

        // 命中的子项要连同上级一起返回，否则父级被筛掉时 linear_to_tree 会把整条子树丢掉；
        // 最上层的保留行改成 pid=0 当根节点，只动这次响应的数据，不回写库
        $keepIds = $this->withAncestors($hitIds);
        $lists   = AdminRole::where('id', 'in', $keepIds)
            ->order($order)
            ->select()
            ->toArray()
        ;
        foreach ($lists as &$row) {
            if (!in_array((int) $row['pid'], $keepIds, true)) {
                $row['pid'] = 0;
            }
        }
        unset($row);

        return [
            'lists' => linear_to_tree($this->decorate($lists), 'children'),
            'count' => $count,
        ];
    }

    /**
     * 命中行 + 它们的全部上级 id
     *
     * @param array $ids
     * @return array
     */
    private function withAncestors(array $ids): array
    {
        $pidMap = AdminRole::column('pid', 'id');
        $keep   = [];
        foreach ($ids as $id) {
            $current = (int) $id;
            // 只在上级真实存在时往上补；已补过的说明它的祖先链走过了，同时防住脏数据里的 pid 环死循环
            while ($current > 0 && isset($pidMap[$current]) && !isset($keep[$current])) {
                $keep[$current] = true;
                $current        = (int) $pidMap[$current];
            }
        }

        return array_keys($keep);
    }

    /**
     * 列表行补齐派生字段（管理员人数 / 已分配菜单）
     *
     * @param array $lists
     * @return array
     */
    private function decorate(array $lists): array
    {
        foreach ($lists as &$row) {
            $row['num']      = AdminRoleMap::where('role_id', $row['id'])->count();
            $row['menu_id']  = AdminMenuMap::where('role_id', $row['id'])->column('menu_id');
        }
        unset($row);

        return $lists;
    }

    /**
     * 角色统计
     *
     * @return array
     */
    public static function stat(): array
    {
        return [
            'total' => AdminRole::count(),
            'enabled' => AdminRole::where('status', 1)->count(),
            'disabled' => AdminRole::where('status', 0)->count(),
        ];
    }

    /**
     * 添加角色
     *
     * @param array $params
     * @return bool
     */
    public static function add(array $params): bool
    {
        Db::startTrans();

        try {
            $menuId = !empty($params['menu_id']) ? $params['menu_id'] : [];

            $role = AdminRole::create([
                'name' => $params['name'],
                'desc' => $params['desc'] ?? '',
                'pid' => $params['pid'] ?? 0,
                'status' => $params['status'] ?? 1,
            ]);

            $data = [];
            foreach ($menuId as $item) {
                if (empty($item)) {
                    continue;
                }
                $data[] = [
                    'role_id' => $role['id'],
                    'menu_id' => $item,
                ];
            }
            (new AdminMenuMap())->insertAll($data);

            Db::commit();

            return true;
        } catch (\Exception $e) {
            Db::rollback();

            throw new BusinessException($e->getMessage());
        }
    }

    /**
     * 编辑角色
     *
     * @param array $params
     * @return bool
     */
    public static function edit(array $params): bool
    {
        Db::startTrans();

        try {
            $menuId = !empty($params['menu_id']) ? $params['menu_id'] : [];

            AdminRole::update([
                'id'   => $params['id'],
                'name' => $params['name'],
                'desc' => $params['desc'] ?? '',
                'pid' => $params['pid'] ?? 0,
                'status' => $params['status'] ?? 1,
            ]);

            if (!empty($menuId)) {
                AdminMenuMap::where(['role_id' => $params['id']])->delete();
                $data = [];
                foreach ($menuId as $item) {
                    $data[] = [
                        'role_id' => $params['id'],
                        'menu_id' => $item,
                    ];
                }
                (new AdminMenuMap())->insertAll($data);
            }

            (new AdminAuthCache())->deleteTag();

            Db::commit();

            return true;
        } catch (\Exception $e) {
            Db::rollback();

            throw new BusinessException($e->getMessage());
        }
    }

    /**
     * 删除角色
     *
     * @param int $id
     */
    public static function delete(int $id)
    {
        // 检查是否有子角色
        if (AdminRole::where('pid', $id)->count() > 0) {
            throw new BusinessException('请先删除下级角色');
        }

        AdminRole::destroy(['id' => $id]);
        (new AdminAuthCache())->deleteTag();

        return true;
    }

    /**
     * 角色数据
     */
    public static function getAllData()
    {
        return AdminRole::where('status', 1)
            ->order(['id' => 'desc'])
            ->select()
            ->toArray()
        ;
    }
}
