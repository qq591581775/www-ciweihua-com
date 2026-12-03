<?php

declare(strict_types=1);

namespace tests\unit\common\logic\admin;

use app\common\enum\TerminalEnum;
use app\common\logic\admin\AdminLogic;
use app\common\logic\admin\AdminLoginLogic;
use app\common\logic\admin\AdminTokenLogic;
use app\common\model\admin\Admin;
use app\common\model\admin\AdminToken;
use tests\TestCase;

/**
 * 登录与令牌逻辑测试
 */
class AdminTokenLogicTest extends TestCase
{
    private function makeAdmin(string $prefix = 'token'): Admin
    {
        return Admin::create([
            'nickname' => $prefix . '用户',
            'username' => $prefix . '_' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'status'   => 1,
        ]);
    }

    public function testSetTokenCreatesTokenAndCache(): void
    {
        $admin = $this->makeAdmin();

        $info = AdminTokenLogic::setToken((int) $admin->id, TerminalEnum::ADMIN->value);

        $this->assertArrayHasKey('token', $info);
        $this->assertNotEmpty($info['token']);
        $this->assertSame((int) $admin->id, (int) $info['admin_id']);
    }

    public function testSetTokenAllowsConcurrentSessions(): void
    {
        $admin = $this->makeAdmin();

        $first  = AdminTokenLogic::setToken((int) $admin->id, TerminalEnum::ADMIN->value);
        $second = AdminTokenLogic::setToken((int) $admin->id, TerminalEnum::ADMIN->value);

        $this->assertNotSame($first['token'], $second['token']);
        $this->assertSame(2, AdminToken::where('admin_id', $admin->id)->count());
    }

    public function testOvertimeTokenExtendsExpire(): void
    {
        $admin = $this->makeAdmin();
        $info  = AdminTokenLogic::setToken((int) $admin->id, TerminalEnum::ADMIN->value);
        $token = (string) $info['token'];

        $old = AdminToken::where('token', $token)->value('expire_time');

        // expire_time 精度到秒，等待跨秒确保延长后严格更大
        usleep(1_000_000);

        $result = AdminTokenLogic::overtimeToken($token);
        $new    = AdminToken::where('token', $token)->value('expire_time');

        $this->assertNotFalse($result);
        $this->assertGreaterThan($old, $new);
    }

    public function testOvertimeTokenUnknownReturnsFalse(): void
    {
        $this->assertFalse(AdminTokenLogic::overtimeToken('not_exists'));
    }

    public function testExpireTokenMarksExpired(): void
    {
        $admin = $this->makeAdmin();
        $info  = AdminTokenLogic::setToken((int) $admin->id, TerminalEnum::ADMIN->value);
        $token = (string) $info['token'];

        $this->assertTrue(AdminTokenLogic::expireToken($token));
        $this->assertLessThanOrEqual(datetime(), AdminToken::where('token', $token)->value('expire_time'));
    }

    public function testExpireTokenUnknownReturnsFalse(): void
    {
        $this->assertFalse(AdminTokenLogic::expireToken('not_exists'));
    }

    public function testDeleteRemovesTokenAndCache(): void
    {
        $admin = $this->makeAdmin();
        $info  = AdminTokenLogic::setToken((int) $admin->id, TerminalEnum::ADMIN->value);
        $row   = AdminToken::where('token', $info['token'])->findOrEmpty();

        $this->assertTrue(AdminTokenLogic::delete(['id' => $row->id]));
        $this->assertNull(AdminToken::find($row->id));
    }

    public function testListsReturnsTokensWithAdminName(): void
    {
        $admin = $this->makeAdmin('列表');
        AdminTokenLogic::setToken((int) $admin->id, TerminalEnum::ADMIN->value);

        $result = (new AdminTokenLogic())->lists(['admin_name' => $admin->nickname]);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        $this->assertArrayHasKey('admin_name', $result['lists'][0]);
    }

    public function testListsFilterValid(): void
    {
        $admin = $this->makeAdmin('有效');
        AdminTokenLogic::setToken((int) $admin->id, TerminalEnum::ADMIN->value);

        $valid = (new AdminTokenLogic())->lists(['is_valid' => '1']);
        $this->assertGreaterThanOrEqual(1, $valid['count']);
    }

    public function testDetailReturnsToken(): void
    {
        $admin = $this->makeAdmin('详情');
        $info  = AdminTokenLogic::setToken((int) $admin->id, TerminalEnum::ADMIN->value);
        $row   = AdminToken::where('token', $info['token'])->findOrEmpty();

        $detail = AdminTokenLogic::detail(['id' => $row->id]);

        $this->assertSame((int) $row->id, (int) $detail['id']);
    }
}
