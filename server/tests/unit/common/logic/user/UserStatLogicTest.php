<?php

declare(strict_types=1);

namespace tests\unit\common\logic\user;

use app\common\logic\user\UserStatLogic;
use app\common\model\user\User;
use app\common\model\user\UserIdentity;
use app\common\model\user\UserLog;
use tests\TestCase;

/**
 * 用户统计看板逻辑测试
 *
 * UserStatLogic::index() 输出 overview / register_trend / terminal / sex 四块。
 * 断言「相对增量」：先取基线，再插入测试数据，断言各指标增长或键存在。
 */
class UserStatLogicTest extends TestCase
{
    /**
     * 建一个用户
     */
    private function makeUser(string $status = '1', string $nickname = '', string $terminal = 'web'): User
    {
        return User::create([
            'sn'       => 'U' . mt_rand(100000, 999999),
            'username' => 'u_' . mt_rand(100000, 999999),
            'nickname' => $nickname !== '' ? $nickname : '统计用户-' . mt_rand(1000, 9999),
            'password' => password_hash('123456', PASSWORD_DEFAULT),
            'terminal' => $terminal,
            'status'   => $status,
        ]);
    }

    /**
     * 建一条用户日志（登录事件 type=2）
     */
    private function makeLog(int $userId, int $type = 2, string $terminal = 'web'): void
    {
        UserLog::create([
            'user_id'  => $userId,
            'nickname' => '日志用户',
            'sn'       => 'U123456',
            'type'     => $type,
            'terminal' => $terminal,
            'browser'  => 'Chrome',
            'ip'       => '127.0.0.1',
        ]);
    }

    /**
     * 总览指标：新增用户使 total / today_new / week_new 增长
     */
    public function testOverviewCountsUsers(): void
    {
        $base = (new UserStatLogic())->index()['overview'];

        $this->makeUser('1', '总览-正常');
        $this->makeUser('0', '总览-禁用');

        $overview = (new UserStatLogic())->index()['overview'];

        $this->assertGreaterThanOrEqual($base['total_users'] + 2, $overview['total_users']);
        $this->assertGreaterThanOrEqual($base['today_new'] + 2, $overview['today_new']);
        $this->assertGreaterThanOrEqual($base['week_new'] + 2, $overview['week_new']);
    }

    /**
     * 今日活跃：插入今日登录日志后增长
     */
    public function testOverviewActiveToday(): void
    {
        $user = $this->makeUser('1', '总览-活跃');
        $base = (new UserStatLogic())->index()['overview'];

        $this->makeLog((int) $user->id);

        $overview = (new UserStatLogic())->index()['overview'];
        $this->assertGreaterThanOrEqual($base['today_active'] + 1, $overview['today_active']);
    }

    /**
     * 实名用户数：已认证用户计入 identity_users
     */
    public function testOverviewIdentityUsers(): void
    {
        $base = (new UserStatLogic())->index()['overview'];

        $user = $this->makeUser('1', '总览-实名');
        UserIdentity::create([
            'user_id'     => (int) $user->id,
            'name'        => '实名用户',
            'id_card'     => '11010119900101' . str_pad((string) mt_rand(0, 9999), 4, '0', STR_PAD_LEFT),
            'sex'         => 1,
            'status'      => 1,
            'front_image' => '/uploads/id.png',
            'back_image'  => '/uploads/id.png',
        ]);

        $overview = (new UserStatLogic())->index()['overview'];
        $this->assertGreaterThanOrEqual($base['identity_users'] + 1, $overview['identity_users']);
    }

    /**
     * 注册趋势：days 决定折线长度，非法值回落 30，日期连续无断点
     */
    public function testRegisterTrend(): void
    {
        $this->makeUser('1', '趋势-用户');

        $trend7  = (new UserStatLogic())->index(['days' => 7])['register_trend'];
        $this->assertCount(7, $trend7['dates']);
        $this->assertCount(7, $trend7['values']);
        $this->assertSame(7, count(array_unique($trend7['dates'])), '日期必须连续不重复');

        $trend90 = (new UserStatLogic())->index(['days' => 90])['register_trend'];
        $this->assertCount(90, $trend90['dates']);

        // 非法 days 回落 30
        $trendInvalid = (new UserStatLogic())->index(['days' => 15])['register_trend'];
        $this->assertCount(30, $trendInvalid['dates']);
    }

    /**
     * 注册终端分布：按 terminal 聚合，名称来自枚举
     */
    public function testTerminalStat(): void
    {
        $this->makeUser('1', '终端-网页', 'web');

        $terminal = (new UserStatLogic())->index()['terminal'];
        $this->assertNotEmpty($terminal);

        $names = array_column($terminal, 'name');
        $this->assertContains('网页端', $names, 'terminal=web 应映射到网页端');
    }

    /**
     * 性别分布：按 sex 聚合，名称来自枚举
     */
    public function testSexStat(): void
    {
        $user = $this->makeUser('1', '统计-性别');
        UserIdentity::create([
            'user_id'     => (int) $user->id,
            'name'        => '性别用户',
            'id_card'     => '11010119900101' . str_pad((string) mt_rand(0, 9999), 4, '0', STR_PAD_LEFT),
            'sex'         => 1,
            'status'      => 1,
            'front_image' => '/uploads/id.png',
            'back_image'  => '/uploads/id.png',
        ]);

        $sex = (new UserStatLogic())->index()['sex'];

        $names = array_column($sex, 'name');
        $this->assertContains('男', $names, 'sex=1 应映射到男');
    }

    /**
     * 四块键完整性
     */
    public function testIndexKeysComplete(): void
    {
        $result = (new UserStatLogic())->index();

        $this->assertArrayHasKey('overview', $result);
        $this->assertArrayHasKey('register_trend', $result);
        $this->assertArrayHasKey('terminal', $result);
        $this->assertArrayHasKey('sex', $result);

        foreach (['total_users', 'today_new', 'week_new', 'today_active', 'identity_users'] as $key) {
            $this->assertArrayHasKey($key, $result['overview'], "overview 缺少键 $key");
        }
        foreach (['dates', 'values'] as $key) {
            $this->assertArrayHasKey($key, $result['register_trend'], "register_trend 缺少键 $key");
        }
    }
}
