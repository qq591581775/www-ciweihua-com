<?php

declare(strict_types=1);

namespace tests\unit\common\logic\admin;

use app\common\enum\TerminalEnum;
use app\common\exception\BusinessException;
use app\common\logic\admin\AdminLoginLogic;
use app\common\model\admin\Admin;
use app\common\model\admin\AdminRole;
use app\common\model\admin\AdminRoleMap;
use tests\TestCase;
use think\facade\Config;

/**
 * B 端统一登录逻辑测试
 */
class AdminLoginLogicTest extends TestCase
{
    private function makeAdmin(string $prefix = 'login'): Admin
    {
        return Admin::create([
            'nickname' => $prefix . '用户',
            'username' => $prefix . '_' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'status'   => 1,
        ]);
    }

    private function giveRole(int $adminId): int
    {
        $role = AdminRole::create([
            'name'      => '角色_' . substr(uniqid(), -6),
            'desc'      => '',
            'pid'       => 0,
            'status'    => 1,
        ]);
        AdminRoleMap::create(['admin_id' => $adminId, 'role_id' => $role->id]);

        return (int) $role->id;
    }

    public function testLoginAsSuperAdminSucceeds(): void
    {
        // 超管固定为 id=1，临时把 id=1 账号密码设为已知值用于登录
        $admin = Admin::find(1);
        $this->assertNotNull($admin, '缺少 id=1 超管账号');
        $admin->password = create_password('123456');
        $admin->save();

        $result = AdminLoginLogic::login(TerminalEnum::ADMIN, [
            'account'  => $admin->username,
            'password' => '123456',
        ]);

        $this->assertArrayHasKey('token', $result);
        $this->assertSame(1, (int) $result['root']);
        $this->assertSame(TerminalEnum::ADMIN->value, $result['terminal']);
    }

    public function testLoginNormalAdminWithRoleSucceeds(): void
    {
        $admin = $this->makeAdmin();
        $this->giveRole((int) $admin->id);

        $result = AdminLoginLogic::login(TerminalEnum::ADMIN, [
            'account'  => $admin->username,
            'password' => '123456',
        ]);

        $this->assertNotEmpty($result['token']);
        $this->assertSame(0, (int) $result['root']);
    }

    public function testLoginWrongPasswordThrows(): void
    {
        $admin = $this->makeAdmin();

        $this->expectException(BusinessException::class);
        AdminLoginLogic::login(TerminalEnum::ADMIN, [
            'account'  => $admin->username,
            'password' => 'wrongpass',
        ]);
    }

    public function testLoginUnknownAccountThrows(): void
    {
        $this->expectException(BusinessException::class);
        AdminLoginLogic::login(TerminalEnum::ADMIN, [
            'account'  => 'no_such_' . substr(uniqid(), -6),
            'password' => '123456',
        ]);
    }

    public function testLoginDisabledAdminThrows(): void
    {
        $admin = $this->makeAdmin('停用');
        Admin::where('id', $admin->id)->update(['status' => 0]);

        $this->expectException(BusinessException::class);
        AdminLoginLogic::login(TerminalEnum::ADMIN, [
            'account'  => $admin->username,
            'password' => '123456',
        ]);
    }

    public function testLoginWithoutRoleThrows(): void
    {
        $admin = $this->makeAdmin('无角色');

        $this->expectException(BusinessException::class);
        AdminLoginLogic::login(TerminalEnum::ADMIN, [
            'account'  => $admin->username,
            'password' => '123456',
        ]);
    }



}
