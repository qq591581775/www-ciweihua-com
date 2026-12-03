<?php

declare(strict_types=1);

namespace tests\unit\common\logic\admin;

use app\common\exception\BusinessException;
use app\common\logic\admin\AdminRoleLogic;
use app\common\model\admin\AdminRole;
use app\common\model\admin\AdminRoleMap;
use tests\TestCase;

/**
 * 角色逻辑测试
 */
class AdminRoleLogicTest extends TestCase
{
    public function testAddCreatesRole(): void
    {
        AdminRoleLogic::add(['name' => '新增角色', 'desc' => '备注', 'status' => 1]);

        $role = AdminRole::where('name', '新增角色')->findOrEmpty();
        $this->assertFalse($role->isEmpty());
        $this->assertSame(0, (int) $role->pid);
    }

    public function testAddWithMenuIdCreatesMenuMap(): void
    {
        $menuId = 1; // 种子菜单 id
        AdminRoleLogic::add(['name' => '带菜单角色', 'menu_id' => [$menuId]]);

        $role = AdminRole::where('name', '带菜单角色')->findOrEmpty();
        $map  = \app\common\model\admin\AdminMenuMap::where('role_id', $role->id)->column('menu_id');
        $this->assertContains($menuId, $map);
    }

    public function testEditUpdatesRoleAndReplacesMenu(): void
    {
        AdminRoleLogic::add(['name' => '编辑角色', 'menu_id' => [1]]);
        $role = AdminRole::where('name', '编辑角色')->findOrEmpty();

        AdminRoleLogic::edit([
            'id'      => $role->id,
            'name'    => '编辑后角色',
            'status'  => 1,
            'menu_id' => [2],
        ]);

        $updated = AdminRole::find($role->id);
        $this->assertSame('编辑后角色', $updated->name);
        $menuIds = \app\common\model\admin\AdminMenuMap::where('role_id', $role->id)->column('menu_id');
        $this->assertSame([2], $menuIds);
    }

    public function testDeleteRemovesRole(): void
    {
        AdminRoleLogic::add(['name' => '待删角色']);
        $role = AdminRole::where('name', '待删角色')->findOrEmpty();

        AdminRoleLogic::delete((int) $role->id);

        // AdminRole::destroy 为硬删除
        $this->assertNull(AdminRole::find($role->id));
    }

    public function testDeleteWithChildrenThrows(): void
    {
        AdminRoleLogic::add(['name' => '父角色']);
        $parent = AdminRole::where('name', '父角色')->findOrEmpty();
        AdminRoleLogic::add(['name' => '子角色', 'pid' => $parent->id]);

        $this->expectException(BusinessException::class);
        AdminRoleLogic::delete((int) $parent->id);
    }

    public function testStatReturnsCounts(): void
    {
        $stat = AdminRoleLogic::stat();

        $this->assertArrayHasKey('total', $stat);
        $this->assertArrayHasKey('enabled', $stat);
        $this->assertArrayHasKey('disabled', $stat);
        $this->assertSame($stat['enabled'] + $stat['disabled'], $stat['total']);
    }

    public function testListsReturnsTree(): void
    {
        AdminRoleLogic::add(['name' => '列表角色']);

        $result = (new AdminRoleLogic())->lists([]);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        $this->assertArrayHasKey('lists', $result);
    }

    public function testListsKeywordFilters(): void
    {
        AdminRoleLogic::add(['name' => '唯一命中词']);

        $result = (new AdminRoleLogic())->lists(['keyword' => '唯一命中词']);

        $this->assertGreaterThanOrEqual(1, $result['count']);
    }

    public function testGetAllDataOnlyEnabled(): void
    {
        AdminRoleLogic::add(['name' => '启用角色', 'status' => 1]);
        AdminRoleLogic::add(['name' => '停用角色', 'status' => 0]);

        $all = AdminRoleLogic::getAllData();

        foreach ($all as $row) {
            $this->assertSame(1, (int) $row['status']);
        }
    }
}
