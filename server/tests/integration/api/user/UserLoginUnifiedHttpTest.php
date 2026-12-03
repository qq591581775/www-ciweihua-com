<?php

declare(strict_types=1);

namespace tests\integration\api\user;

use app\common\cache\user\UserTokenCache;
use app\common\enum\TerminalEnum;
use app\common\enum\user\UserLoginSceneEnum;
use app\common\model\user\User;
use app\common\model\user\UserToken;
use tests\HttpTestCase;

/**
 * C 端统一登录集成测试
 *
 * C 端只有 user 一张账号表，所有用户侧终端共用同一批用户，
 * 同一用户在不同终端各持一枚令牌，互不顶掉。
 */
class UserLoginUnifiedHttpTest extends HttpTestCase
{
    private const LOGIN_URI = '/api/user.account/account';

    /**
     * 建一个可登录的 user 账号
     *
     * @return array{0:string,1:string,2:int}
     */
    private function createUser(): array
    {
        $username = 'usr' . mt_rand(100000, 999999);
        $password = 'user123456';

        $user = User::create([
            'sn'       => 'U' . mt_rand(10000000, 99999999),
            'username' => $username,
            'nickname' => 'C端测试用户',
            'password' => create_password($password),
            'terminal' => 'web',
            'status'   => 1,
        ]);

        return [$username, $password, (int) $user->id];
    }

    /**
     * 同一 user 账号能在所有用户侧终端登录，令牌按终端分开落地
     */
    public function testUserCanLoginEveryConsumerTerminal(): void
    {
        [$username, $password, $userId] = $this->createUser();

        $tokens = [];
        foreach ([
            TerminalEnum::PC,
            TerminalEnum::WEB,
            TerminalEnum::WEAPP,
            TerminalEnum::OFFICIAL,
            TerminalEnum::H5,
            TerminalEnum::IOS,
            TerminalEnum::ANDROID,
        ] as $terminalCase) {
            $terminal = $terminalCase->value;
            $response = $this->postAnonymous(self::LOGIN_URI, [
                'account'  => $username,
                'password' => $password,
                'terminal' => $terminal,
                'scene'    => UserLoginSceneEnum::ACCOUNT_PASSWORD->value,
            ]);

            $this->assertSuccess($response, "用户登录终端 {$terminal} 失败：" . (string) ($response['msg'] ?? ''));
            $this->assertNotEmpty($response['data']['token'], "终端 {$terminal} 未返回 token");
            $tokens[$terminal] = (string) $response['data']['token'];
        }

        $this->assertCount(7, array_unique(array_values($tokens)), '每个用户侧终端都应换发独立令牌');

        $rows = UserToken::where('user_id', $userId)->column('terminal');
        $this->assertEqualsCanonicalizing(
            ['pc', 'web', 'weapp', 'official', 'h5', 'ios', 'android'],
            array_values(array_unique($rows)),
            '应同时存在软件端、网页端与全部移动渠道令牌'
        );
    }

    /**
     * 同一终端允许多个会话并存：两个浏览器同时登录，先登录的不会被踢下线
     *
     * 这里直接校验令牌缓存/数据行，而不是再发一次带 token 的 HTTP 请求：
     * phpunit 在同一进程内先后跑 adminapi 与 api，Route 单例会把上一个应用的
     * config/route.php 路由级中间件组留着，api 请求会被 adminapi 的 LoginMiddleware
     * 误拦成 -1（真实服务器每请求独立进程，不存在这个问题，已用 curl 双重验证）。
     */
    public function testSameTerminalAllowsConcurrentSessions(): void
    {
        [$username, $password] = $this->createUser();

        $payload = [
            'account'  => $username,
            'password' => $password,
            'terminal' => TerminalEnum::WEB->value,
            'scene'    => UserLoginSceneEnum::ACCOUNT_PASSWORD->value,
        ];

        $first = $this->postAnonymous(self::LOGIN_URI, $payload);
        $this->assertSuccess($first);
        $second = $this->postAnonymous(self::LOGIN_URI, $payload);
        $this->assertSuccess($second);

        $tokenA = (string) ($first['data']['token'] ?? '');
        $tokenB = (string) ($second['data']['token'] ?? '');
        $this->assertNotSame($tokenA, $tokenB, '每次登录都应换发新令牌');

        // 两枚令牌都必须仍然有效：先登录的那台不能被后登录的顶下线
        $cache = new UserTokenCache();
        $this->assertNotEmpty($cache->getUserInfo($tokenA), '先登录的浏览器 token 已失效');
        $this->assertNotEmpty($cache->getUserInfo($tokenB), '后登录的浏览器 token 不可用');

        // 同一用户同一终端在表里并存两条会话
        $rows = UserToken::where('user_id', $cache->getUserInfo($tokenA)['user_id'])
            ->where('terminal', TerminalEnum::WEB->value)
            ->column('token');
        $this->assertContains($tokenA, $rows);
        $this->assertContains($tokenB, $rows);
    }

    /**
     * 密码错误 / 账号不存在时不能登录
     */
    public function testWrongPasswordIsRejected(): void
    {
        [$username, , ] = $this->createUser();

        $response = $this->postAnonymous(self::LOGIN_URI, [
            'account'  => $username,
            'password' => 'wrong123456',
            'terminal' => TerminalEnum::WEB->value,
            'scene'    => UserLoginSceneEnum::ACCOUNT_PASSWORD->value,
        ]);

        $this->assertFailed($response);
        $this->assertStringContainsString('密码错误', $response['msg']);
    }
}
