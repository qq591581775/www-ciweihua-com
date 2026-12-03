<?php

declare(strict_types=1);

namespace tests\unit\common\logic\admin;

use app\common\exception\BusinessException;
use app\common\logic\admin\AdminLogic;
use app\common\logic\admin\AdminRoleLogic;
use app\common\model\admin\Admin;
use app\common\model\admin\AdminRoleMap;
use tests\TestCase;

/**
 * 管理员逻辑测试
 */
class AdminLogicTest extends TestCase
{
    private function makeAdmin(string $prefix = 'admin', array $extra = []): Admin
    {
        return Admin::create(array_merge([
            'nickname' => $prefix . '用户',
            'username' => $prefix . '_' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'status'   => 1,
        ], $extra));
    }

    public function testAddCreatesAdminWithRoles(): void
    {
        $roleId = AdminRoleLogic::add(['name' => '测试角色']) ? AdminRoleLogic::getAllData()[0]['id'] : 0;

        AdminLogic::add([
            'nickname' => '新增用户',
            'username' => 'add_' . substr(uniqid(), -6),
            'password' => '123456',
            'role_id'  => $roleId ? [$roleId] : [],
        ]);

        $admin = Admin::where('nickname', '新增用户')->findOrEmpty();
        $this->assertFalse($admin->isEmpty(), '应能查到新增的管理员');

        $roleIds = AdminRoleMap::where('admin_id', $admin->id)->column('role_id');
        if ($roleId) {
            $this->assertContains($roleId, $roleIds);
        }
    }

    public function testAddRejectsDuplicateUsername(): void
    {
        $username = 'dup_' . substr(uniqid(), -6);
        $this->makeAdmin('重复用户', ['username' => $username]);

        $this->expectException(BusinessException::class);
        AdminLogic::add([
            'nickname' => '重复用户2',
            'username' => $username,
            'password' => '123456',
        ]);
    }

    public function testEditUpdatesAdminAndRoles(): void
    {
        $roleId = AdminRoleLogic::add(['name' => '编辑角色']) ? AdminRoleLogic::getAllData()[0]['id'] : 0;
        $admin  = $this->makeAdmin('编辑用户');

        AdminLogic::edit([
            'id'       => $admin->id,
            'nickname' => '改后昵称',
            'username' => $admin->username,
            'status'   => 1,
            'role_id'  => $roleId ? [$roleId] : [],
        ]);

        $updated = Admin::find($admin->id);
        $this->assertSame('改后昵称', $updated->nickname);
        $roleIds = AdminRoleMap::where('admin_id', $admin->id)->column('role_id');
        if ($roleId) {
            $this->assertContains($roleId, $roleIds);
        }
    }

    public function testEditWithPasswordChangesHash(): void
    {
        $admin = $this->makeAdmin('改密用户');

        AdminLogic::edit([
            'id'       => $admin->id,
            'nickname' => $admin->nickname,
            'username' => $admin->username,
            'status'   => 1,
            'role_id'  => [],
            'password' => 'newpass888',
        ]);

        $updated = Admin::find($admin->id);
        $this->assertTrue(verify_password('newpass888', (string) $updated->password));
    }

    public function testDeleteSkipsSuperAdmin(): void
    {
        $superId = 1;

        AdminLogic::delete(['id' => $superId]);

        $this->assertNotNull(Admin::find($superId), '超管不应被删除');
    }

    public function testDeleteRemovesAdminAndRoleMap(): void
    {
        $admin = $this->makeAdmin('待删用户');

        AdminLogic::delete(['id' => $admin->id]);

        // Admin 不做软删除，destroy 为物理删除
        $this->assertNull(Admin::find($admin->id));
        $this->assertSame(0, AdminRoleMap::where('admin_id', $admin->id)->count());
    }

    public function testListsReturnsAdminsWithRoleName(): void
    {
        $this->makeAdmin('列表用户');

        $result = (new AdminLogic())->lists(['nickname' => '列表用户']);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        $this->assertArrayHasKey('role_list', $result['lists'][0]);
        $this->assertArrayHasKey('role_name', $result['lists'][0]);
    }

    public function testListsFilterByKeyword(): void
    {
        $this->makeAdmin('关键词命中');

        $result = (new AdminLogic())->lists(['keyword' => '关键词命中']);

        $this->assertGreaterThanOrEqual(1, $result['count']);
    }

    public function testDetailReturnsAdmin(): void
    {
        $admin = $this->makeAdmin('详情用户');

        $detail = AdminLogic::detail(['id' => $admin->id]);

        $this->assertSame($admin->id, $detail['id']);
        $this->assertArrayHasKey('role_id', $detail);
    }

    public function testDetailWithAuthActionReturnsMenuAndPermissions(): void
    {
        $admin = $this->makeAdmin('授权用户');

        $result = AdminLogic::detail(['id' => $admin->id], 'auth');

        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('menu', $result);
        $this->assertArrayHasKey('permissions', $result);
    }

    public function testLoginDelegatesToAdminLoginLogic(): void
    {
        $admin = $this->makeAdmin('登录用户');
        \app\common\model\admin\AdminRole::create([
            'name'      => '登录角色_' . substr(uniqid(), -6),
            'desc'      => '',
            'pid'       => 0,
            'status'    => 1,
        ]);
        $role = \app\common\model\admin\AdminRole::where('name', 'like', '登录角色_%')->order('id', 'desc')->find();
        \app\common\model\admin\AdminRoleMap::create(['admin_id' => $admin->id, 'role_id' => $role->id]);

        $result = (new AdminLogic())->login([
            'account'  => $admin->username,
            'password' => '123456',
            'terminal' => 'admin',
        ]);

        $this->assertArrayHasKey('token', $result);
        $this->assertNotEmpty($result['token']);
    }

    public function testExpireTokenMarksExpired(): void
    {
        $admin = $this->makeAdmin('过期用户');
        \app\common\model\admin\AdminRole::create([
            'name'      => '过期角色_' . substr(uniqid(), -6),
            'desc'      => '',
            'pid'       => 0,
            'status'    => 1,
        ]);
        $role = \app\common\model\admin\AdminRole::where('name', 'like', '过期角色_%')->order('id', 'desc')->find();
        \app\common\model\admin\AdminRoleMap::create(['admin_id' => $admin->id, 'role_id' => $role->id]);

        $result = (new AdminLogic())->login([
            'account'  => $admin->username,
            'password' => '123456',
            'terminal' => 'admin',
        ]);
        $token = (string) $result['token'];

        $this->assertTrue(AdminLogic::expireToken($token));
        $this->assertNotNull(Admin::find($admin->id)); // 账号还在
    }

    public function testExpireTokenUnknownReturnsFalse(): void
    {
        $this->assertFalse(AdminLogic::expireToken('not_exists_token'));
    }
}
