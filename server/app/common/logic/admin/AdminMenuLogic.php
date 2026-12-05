<?php

namespace app\common\logic\admin;

use app\BaseLogic;
use app\common\model\admin\Admin;
use app\common\model\admin\AdminMenu;
use app\common\model\admin\AdminMenuMap;
use app\common\model\admin\AdminRoleMap;

/**
 * 系统菜单
 */
class AdminMenuLogic extends BaseLogic
{
    /**
     * 菜单列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params): array
    {
        $where = $this->buildWhere($params, [
            'name'        => 'like',
            'type'        => 'str',
            'url'         => 'like',
            'update_time' => 'time',
        ]);

        // 快捷关键词：匹配菜单名称、页面路径或接口权限
        $keyword = trim((string) ($params['keyword'] ?? ''));
        if ('' !== $keyword) {
            $like   = '%' . $keyword . '%';
            $where[] = function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->whereOr('url', 'like', $like)
                    ->whereOr('perms', 'like', $like)
                ;
            };
        }

        $append = ['type_desc', 'type_color'];
        $order  = ['sort' => 'desc', 'id' => 'asc'];

        // 无筛选：整表转树，与本页改版前的口径一致
        if (empty($where)) {
            $lists = linear_to_tree(
                AdminMenu::order($order)->append($append)->select()->toArray(),
                'children'
            );

            return [
                'lists' => $lists,
                'count' => AdminMenu::count(),
            ];
        }

        $hitIds = AdminMenu::where($where)->column('id');
        $count  = count($hitIds);
        if (empty($hitIds)) {
            return ['lists' => [], 'count' => 0];
        }

        // 命中的子项要连同上级一起返回，否则父级被筛掉时 linear_to_tree 会把整条子树丢掉；
        // 最上层的保留行改成 pid=0 当根节点，只动这次响应的数据，不回写库
        $keepIds = $this->withAncestors($hitIds);
        $lists   = AdminMenu::where('id', 'in', $keepIds)
            ->order($order)
            ->append($append)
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
            'lists' => linear_to_tree($lists, 'children'),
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
        $pidMap = AdminMenu::column('pid', 'id');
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
     * 获取平台管理员对应的角色菜单
     *
     * @param mixed $adminId
     * @return array
     */
    public static function getMenuByAdminId($adminId): array
    {
        $admin = Admin::findOrEmpty($adminId)->append(['role_id']);

        $where   = [];
        $where[] = ['type', 'in', ['M', 'C']];

        if (!is_super_admin((int) $admin['id'])) {
            $roleMenu = AdminMenuMap::whereIn('role_id', $admin['role_id'])->column('menu_id');
            $where[]  = ['id', 'in', $roleMenu];
        }

        $menu = AdminMenu::where($where)
            ->order(['sort' => 'desc', 'id' => 'asc'])
            ->select()
            ->toArray()
        ;

        return linear_to_tree($menu, 'children');
    }

    /**
     * 添加菜单
     *
     * @param array $params
     */
    public static function add(array $params)
    {
        return AdminMenu::create([
            'pid'        => $params['pid'],
            'type'       => $params['type'],
            'name'       => $params['name'],
            // 图标只允许挂在一级菜单，下级菜单即使接口传了也清空
            'icon'       => 0 === (int) $params['pid'] ? ($params['icon'] ?? '') : '',
            'sort'       => $params['sort'],
            'url'        => $params['url']    ?? '',
            'perms'      => $params['perms']  ?? '',
            'is_show'    => $params['is_show'],
        ]);
    }

    /**
     * 编辑菜单
     *
     * @param array $params
     */
    public static function edit(array $params)
    {
        return AdminMenu::update([
            'id'         => $params['id'],
            'pid'        => $params['pid'],
            'type'       => $params['type'],
            'name'       => $params['name'],
            // 图标只允许挂在一级菜单，下级菜单即使接口传了也清空
            'icon'       => 0 === (int) $params['pid'] ? ($params['icon'] ?? '') : '',
            'sort'       => $params['sort'],
            'url'        => $params['url']    ?? '',
            'perms'      => $params['perms']  ?? '',
            'is_show'    => $params['is_show'],
        ]);
    }

    /**
     * 详情
     *
     * @param mixed $params
     */
    public static function detail($params)
    {
        return AdminMenu::findOrEmpty($params['id'])->toArray();
    }

    /**
     * 删除菜单
     *
     * @param mixed $params
     */
    public static function delete($params)
    {
        // 删除菜单
        AdminMenu::destroy($params['id']);
        // 删除角色-菜单表中 与该菜单关联的记录
        AdminMenuMap::where(['menu_id' => $params['id']])->delete();
    }

    /**
     * 全部数据
     */
    public static function getAllData()
    {
        $data = AdminMenu::order(['sort' => 'desc', 'id' => 'desc'])
            ->field('id,pid,name')
            ->select()
            ->toArray()
        ;

        return linear_to_tree($data, 'children');
    }

    /**
     * 获取全部权限
     */
    public static function getAllAuth()
    {
        // 权限标识统一取 perms（接口地址）；url 只表示页面路径，不参与鉴权
        return AdminMenu::distinct(true)
            ->where('perms', '<>', '')
            ->column('perms')
        ;
    }

    /**
     * 获取当前管理员角色按钮权限
     *
     * @param mixed $admin
     */
    public static function getBtnAuthByRoleId($admin)
    {
        if (is_super_admin((int) ($admin['id'] ?? 0))) {
            return ['*'];
        }

        $menuId = AdminMenuMap::whereIn('role_id', $admin['role_id'])
            ->column('menu_id')
        ;

        $where[] = ['perms', '<>', ''];

        $roleAuth = AdminMenu::distinct(true)
            ->where('id', 'in', $menuId)
            ->where($where)
            ->column('perms')
        ;

        $allAuth = AdminMenu::distinct(true)
            ->where($where)
            ->column('perms')
        ;

        $hasAllAuth = array_diff($allAuth, $roleAuth);
        if (empty($hasAllAuth)) {
            return ['*'];
        }

        return $roleAuth;
    }

    /**
     * 获取管理员角色关联的菜单id(菜单，权限)
     *
     * @param int $adminId
     * @return array
     */
    public static function getAuthByAdminId(int $adminId): array
    {
        $roleIds = AdminRoleMap::where('admin_id', $adminId)->column('role_id');
        $menuId  = AdminMenuMap::whereIn('role_id', $roleIds)->column('menu_id');

        return AdminMenu::distinct(true)
            ->where([
                ['perms', '<>', ''],
                ['id', 'in', array_unique($menuId)],
            ])
            ->column('perms')
        ;
    }
}
