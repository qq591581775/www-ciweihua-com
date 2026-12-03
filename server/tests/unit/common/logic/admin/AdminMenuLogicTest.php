<?php

declare(strict_types=1);

namespace tests\unit\common\logic\admin;

use app\common\logic\admin\AdminLogic;
use app\common\logic\admin\AdminMenuLogic;
use app\common\model\admin\Admin;
use app\common\model\admin\AdminMenu;
use app\common\model\admin\AdminMenuMap;
use app\common\model\admin\AdminRole;
use tests\TestCase;

/**
 * 菜单逻辑测试
 */
class AdminMenuLogicTest extends TestCase
{
    public function testAddCreatesMenu(): void
    {
        AdminMenuLogic::add([
            'pid'     => 0,
            'type'    => 'C',
            'name'    => '测试菜单',
            'icon'    => 'el-icon-User',
            'sort'   => 100,
            'url'    => 'test.menu/lists',
            'is_show' => 1,
        ]);

        $menu = AdminMenu::where('name', '测试菜单')->findOrEmpty();
        $this->assertFalse($menu->isEmpty());
        $this->assertSame('test.menu/lists', $menu->url);
    }

    public function testEditUpdatesMenu(): void
    {
        AdminMenuLogic::add([
            'pid'     => 0,
            'type'    => 'C',
            'name'    => '待编辑菜单',
            'sort'    => 100,
            'is_show' => 1,
        ]);
        $menu = AdminMenu::where('name', '待编辑菜单')->findOrEmpty();

        AdminMenuLogic::edit([
            'id'     => $menu->id,
            'pid'    => 0,
            'type'   => 'C',
            'name'   => '编辑后菜单',
            'sort'   => 90,
            'is_show' => 1,
        ]);

        $this->assertSame('编辑后菜单', AdminMenu::find($menu->id)->name);
        $this->assertSame(90, (int) AdminMenu::find($menu->id)->sort);
    }

    public function testDetailReturnsMenu(): void
    {
        AdminMenuLogic::add([
            'pid'     => 0,
            'type'    => 'C',
            'name'    => '详情菜单',
            'sort'    => 100,
            'is_show' => 1,
        ]);
        $menu = AdminMenu::where('name', '详情菜单')->findOrEmpty();

        $detail = AdminMenuLogic::detail(['id' => $menu->id]);

        $this->assertSame('详情菜单', $detail['name']);
    }

    public function testDeleteRemovesMenuAndMenuMap(): void
    {
        AdminMenuLogic::add([
            'pid'     => 0,
            'type'    => 'C',
            'name'    => '待删菜单',
            'sort'    => 100,
            'is_show' => 1,
        ]);
        $menu = AdminMenu::where('name', '待删菜单')->findOrEmpty();
        AdminMenuMap::create(['role_id' => 1, 'menu_id' => $menu->id]);

        AdminMenuLogic::delete(['id' => $menu->id]);

        $this->assertNull(AdminMenu::find($menu->id));
        $this->assertSame(0, AdminMenuMap::where('menu_id', $menu->id)->count());
    }

    public function testListsReturnsTree(): void
    {
        $result = (new AdminMenuLogic())->lists([]);

        $this->assertArrayHasKey('lists', $result);
        $this->assertArrayHasKey('count', $result);
        $this->assertGreaterThan(0, $result['count']);
    }

    public function testListsKeywordFilters(): void
    {
        $result = (new AdminMenuLogic())->lists(['keyword' => '菜单']);

        $this->assertGreaterThanOrEqual(1, $result['count']);
    }

    public function testGetAllDataReturnsTree(): void
    {
        $data = AdminMenuLogic::getAllData();

        $this->assertIsArray($data);
        $this->assertNotEmpty($data);
    }

    public function testGetAllAuthReturnsUrls(): void
    {
        $urls = AdminMenuLogic::getAllAuth();

        $this->assertIsArray($urls);
        $this->assertNotEmpty($urls);
    }

    public function testGetMenuByAdminIdSuperAdminReturnsTree(): void
    {
        $superId = 1;

        $menu = AdminMenuLogic::getMenuByAdminId($superId);

        $this->assertIsArray($menu);
        $this->assertNotEmpty($menu);
    }

    public function testGetBtnAuthByRoleIdSuperAdminReturnsWildcard(): void
    {
        $result = AdminMenuLogic::getBtnAuthByRoleId(['id' => 1, 'role_id' => []]);

        $this->assertSame(['*'], $result);
    }

    public function testGetBtnAuthByRoleIdNormalAdmin(): void
    {
        // 超管 id=1 会被 is_super_admin 判为超管，用非超管账号
        $admin = Admin::create([
            'nickname' => '权限用户',
            'username' => 'perm_' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'status'   => 1,
        ]);
        $adminData = $admin->append(['role_id'])->toArray();

        $result = AdminMenuLogic::getBtnAuthByRoleId($adminData);
        $this->assertIsArray($result);
    }

    public function testGetAuthByAdminIdReturnsUrls(): void
    {
        $admin = Admin::create([
            'nickname' => '授权用户',
            'username' => 'auth_' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'status'   => 1,
        ]);

        $urls = AdminMenuLogic::getAuthByAdminId((int) $admin->id);

        $this->assertIsArray($urls);
    }
}
