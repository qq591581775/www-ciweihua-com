<?php

declare(strict_types=1);

namespace tests\unit\common\logic\user;

use app\common\enum\TerminalEnum;
use app\common\exception\BusinessException;
use app\common\logic\user\UserTokenLogic;
use app\common\model\user\User;
use app\common\model\user\UserToken;
use app\common\service\token\UserTokenService;
use tests\TestCase;

/**
 * 用户令牌逻辑测试
 */
class UserTokenLogicTest extends TestCase
{
    private function makeUser(): User
    {
        return User::create([
            'sn'       => 'U' . mt_rand(10000000, 99999999),
            'username' => 'ut_' . substr(uniqid(), -6),
            // user.nickname 唯一索引：同一测试里建多个用户必须各用不同昵称
            'nickname' => '令牌用户' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'terminal' => 'web',
            'status'   => 1,
        ]);
    }

    private function makeToken(int $userId): string
    {
        $info = UserTokenService::setToken($userId, TerminalEnum::WEB->value);
        return (string) $info['token'];
    }

    public function testListsReturnsTokensWithUsername(): void
    {
        $user = $this->makeUser();
        $this->makeToken((int) $user->id);

        $result = (new UserTokenLogic())->lists(['user_name' => $user->username]);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        $this->assertSame($user->username, $result['lists'][0]['username']);
        $this->assertArrayHasKey('terminal_desc', $result['lists'][0]);
        $this->assertArrayHasKey('is_valid', $result['lists'][0]);
    }

    public function testListsFilterByTokenExact(): void
    {
        $user = $this->makeUser();
        $token = $this->makeToken((int) $user->id);

        $result = (new UserTokenLogic())->lists(['token' => $token]);

        $this->assertGreaterThanOrEqual(1, $result['count']);
    }

    public function testListsFilterByTerminal(): void
    {
        $user = $this->makeUser();
        $this->makeToken((int) $user->id);

        $result = (new UserTokenLogic())->lists(['terminal' => TerminalEnum::WEB->value]);

        $this->assertGreaterThanOrEqual(1, $result['count']);
    }

    public function testListsFilterValidOnly(): void
    {
        $user = $this->makeUser();
        $this->makeToken((int) $user->id);

        $valid = (new UserTokenLogic())->lists(['is_valid' => '1']);
        $this->assertGreaterThanOrEqual(1, $valid['count']);
        foreach ($valid['lists'] as $row) {
            $this->assertSame(1, (int) $row['is_valid']);
        }
    }

    public function testListsFilterByUserKeywordMatchMobile(): void
    {
        $user = $this->makeUser();
        User::where('id', $user->id)->update(['mobile' => '13800138000']);
        $this->makeToken((int) $user->id);

        $result = (new UserTokenLogic())->lists(['user_name' => '13800138000']);

        $this->assertGreaterThanOrEqual(1, $result['count']);
    }

    public function testDetailReturnsToken(): void
    {
        $user = $this->makeUser();
        $token = $this->makeToken((int) $user->id);
        $row = UserToken::where('token', $token)->findOrEmpty();

        $detail = UserTokenLogic::detail(['id' => $row->id]);

        $this->assertSame($row->id, $detail['id']);
        $this->assertSame($user->username, $detail['user']['username'] ?? '');
    }

    public function testMineReturnsOwnDevicesWithoutToken(): void
    {
        $user = $this->makeUser();
        $token = $this->makeToken((int) $user->id);
        $other = $this->makeUser();
        $this->makeToken((int) $other->id);

        $result = (new UserTokenLogic())->mine((int) $user->id, $token);

        $this->assertSame(1, $result['count']);
        $this->assertArrayNotHasKey('token', $result['lists'][0], '不应下发令牌原文');
        // 当前使用中的设备标记 is_current
        $this->assertSame(1, (int) $result['lists'][0]['is_current']);
    }

    public function testRemoveOwnThrowsOnCurrent(): void
    {
        $user = $this->makeUser();
        $token = $this->makeToken((int) $user->id);
        $row = UserToken::where('token', $token)->findOrEmpty();

        $this->expectException(BusinessException::class);
        UserTokenLogic::removeOwn((int) $user->id, (int) $row->id, $token);
    }

    public function testRemoveOwnDeletesOtherDevice(): void
    {
        $user = $this->makeUser();
        $current = $this->makeToken((int) $user->id);
        $second = $this->makeToken((int) $user->id);
        $row = UserToken::where('token', $second)->findOrEmpty();

        $this->assertTrue(UserTokenLogic::removeOwn((int) $user->id, (int) $row->id, $current));
        $this->assertNull(UserToken::find($row->id));
    }

    public function testRemoveOwnUnknownThrows(): void
    {
        $user = $this->makeUser();

        $this->expectException(BusinessException::class);
        UserTokenLogic::removeOwn((int) $user->id, 999999, 'x');
    }

    public function testDeleteRemovesMultiple(): void
    {
        $user = $this->makeUser();
        $tokenA = $this->makeToken((int) $user->id);
        $tokenB = $this->makeToken((int) $user->id);
        $rowA = UserToken::where('token', $tokenA)->findOrEmpty();
        $rowB = UserToken::where('token', $tokenB)->findOrEmpty();

        $this->assertTrue(UserTokenLogic::delete(['id' => [$rowA->id, $rowB->id]]));
        $this->assertNull(UserToken::find($rowA->id));
        $this->assertNull(UserToken::find($rowB->id));
    }
}
