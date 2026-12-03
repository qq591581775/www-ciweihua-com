<?php

declare(strict_types=1);

namespace tests\unit\common\logic\user;

use app\common\enum\TerminalEnum;
use app\common\logic\user\UserLogic;
use app\common\model\user\User;
use app\common\model\user\UserToken;
use app\common\service\token\UserTokenService;
use tests\TestCase;
use think\facade\Db;

/**
 * 用户逻辑测试（后台：查询与状态维护）
 */
class UserLogicTest extends TestCase
{
    private function makeUser(array $extra = []): User
    {
        return User::create(array_merge([
            'sn'       => 'U' . mt_rand(10000000, 99999999),
            'username' => 'ul_' . substr(uniqid(), -6),
            // user.nickname 唯一索引：同一测试里建多个用户必须各用不同昵称
            'nickname' => '用户逻辑用户' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'terminal' => 'web',
            'status'   => 1,
        ], $extra));
    }

    public function testListsReturnsUsersWithDescriptions(): void
    {
        $this->makeUser(['nickname' => '列表命中用户']);

        $result = (new UserLogic())->lists(['nickname' => '列表命中用户']);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        $first = $result['lists'][0];
        $this->assertArrayHasKey('terminal_desc', $first);
        $this->assertArrayHasKey('group_name', $first);
        $this->assertArrayNotHasKey('password', $first, '不应暴露密码哈希');
        $this->assertArrayNotHasKey('paypassword', $first, '不应暴露支付密码哈希');
    }

    public function testListsFilterByStatus(): void
    {
        $this->makeUser(['status' => 1]);
        $this->makeUser(['status' => 0]);

        $enabled = (new UserLogic())->lists(['status' => '1']);
        $disabled = (new UserLogic())->lists(['status' => '0']);

        $this->assertGreaterThanOrEqual(1, $enabled['count']);
        $this->assertGreaterThanOrEqual(1, $disabled['count']);
    }

    public function testDetailReturnsUser(): void
    {
        $user = $this->makeUser();

        $detail = (new UserLogic())->detail((int) $user->id);

        $this->assertSame($user->username, $detail['username']);
        $this->assertArrayHasKey('terminal_desc', $detail);
        $this->assertArrayHasKey('status_desc', $detail);
        $this->assertArrayNotHasKey('password', $detail);
        $this->assertArrayNotHasKey('paypassword', $detail);
    }

    public function testDetailMissingReturnsEmpty(): void
    {
        $this->assertSame([], (new UserLogic())->detail(999999));
    }

    public function testUpdateDisableExpiresTokens(): void
    {
        $user = $this->makeUser();
        $info = UserTokenService::setToken((int) $user->id, TerminalEnum::WEB->value);
        $token = (string) $info['token'];
        $this->assertNotNull(UserToken::where('token', $token)->find());

        (new UserLogic())->update([
            'id'           => $user->id,
            'update_field' => 'status',
            'update_value' => 0,
        ]);

        $this->assertSame(0, (int) User::find($user->id)->status);
        $this->assertLessThanOrEqual(datetime(), UserToken::where('token', $token)->value('expire_time'), '禁用应作废令牌');
    }

    public function testUpdateGroupDoesNotExpireTokens(): void
    {
        $user = $this->makeUser();
        $info = UserTokenService::setToken((int) $user->id, TerminalEnum::WEB->value);
        $token = (string) $info['token'];
        $before = UserToken::where('token', $token)->value('expire_time');

        (new UserLogic())->update([
            'id'           => $user->id,
            'update_field' => 'group_id',
            'update_value' => 1,
        ]);

        $this->assertSame(1, (int) Db::name('user_group_map')->where('user_id', $user->id)->where('group_id', 1)->count());
        // 改分组不动登录态，过期时间不变
        $this->assertSame($before, UserToken::where('token', $token)->value('expire_time'));
    }

    public function testUpdateGroupZeroClearsMap(): void
    {
        $user = $this->makeUser();
        (new UserLogic())->update([
            'id'           => $user->id,
            'update_field' => 'group_id',
            'update_value' => 1,
        ]);
        $this->assertSame(1, (int) Db::name('user_group_map')->where('user_id', $user->id)->count());

        (new UserLogic())->update([
            'id'           => $user->id,
            'update_field' => 'group_id',
            'update_value' => 0,
        ]);
        $this->assertSame(0, (int) Db::name('user_group_map')->where('user_id', $user->id)->count());
    }

    public function testUpdateMultipleIds(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();

        (new UserLogic())->update([
            'id'           => [$userA->id, $userB->id],
            'update_field' => 'status',
            'update_value' => 0,
        ]);

        $this->assertSame(0, (int) User::find($userA->id)->status);
        $this->assertSame(0, (int) User::find($userB->id)->status);
    }
}
