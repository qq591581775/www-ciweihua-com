<?php

declare(strict_types=1);

namespace tests\unit\common\service;

use app\common\exception\BusinessException;
use app\common\service\bot\BotDriver;
use app\common\service\bot\BotManager;
use app\common\service\support\DriverRegistry;
use tests\TestCase as DbTestCase;

/**
 * 多平台机器人门面离线单测.
 *
 * 覆盖：平台注册 / 配置读写（密钥打码）/ 发送成功与失败分支 / 未知平台拦截。
 * 真实网络通道用注册进 DriverRegistry 的替身驱动（OkBotDriver / FailBotDriver）替代，
 * 不真实请求钉钉 / 飞书等 Webhook；send() 内的日志落库由事务统一回滚。
 */
final class BotTest extends DbTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DriverRegistry::reset();
        BotManager::boot();
        \think\facade\Config::set(['bot' => ['default' => 'dingtalk']], null);
    }

    protected function tearDown(): void
    {
        DriverRegistry::reset();
        parent::tearDown();
    }

    // ------------------------------------------------------------------
    // 平台注册
    // ------------------------------------------------------------------

    public function testBootRegistersAllPlatformsAndOptions(): void
    {
        $options = BotManager::options();

        self::assertSame(
            [
                'dingtalk'  => '钉钉群机器人',
                'feishu'    => '飞书群机器人',
                'entwechat' => '企业微信群机器人',
                'telegram'  => 'Telegram 机器人',
            ],
            $options
        );
        foreach (['dingtalk', 'feishu', 'entwechat', 'telegram'] as $name) {
            self::assertTrue(DriverRegistry::has('bot', $name), $name . ' 应已注册');
        }
    }

    // ------------------------------------------------------------------
    // 配置读取
    // ------------------------------------------------------------------

    public function testConfigMergesPerPlatformDefaults(): void
    {
        $config = BotManager::config();

        self::assertSame('dingtalk', $config['default']);
        foreach (['dingtalk', 'feishu', 'entwechat', 'telegram'] as $name) {
            self::assertArrayHasKey($name, $config);
            self::assertArrayHasKey('timeout', $config[$name]);
            self::assertSame(10, $config[$name]['timeout']);
        }
        self::assertSame('https://api.telegram.org', $config['telegram']['endpoint']);
    }

    public function testGetConfigMasksSecrets(): void
    {
        \think\facade\Config::set(['bot' => [
            'default'  => 'feishu',
            'dingtalk' => ['webhook' => 'https://oapi.dingtalk.com/robot/send?access_token=x', 'secret' => 'DT-SECRET'],
            'feishu'   => ['webhook' => 'https://open.feishu.cn/robot/v2/hook/x', 'secret' => 'FS-SECRET'],
            'telegram' => ['token' => 'TG-TOKEN', 'chat_id' => '123'],
        ]], null);

        $config = BotManager::getConfig();

        self::assertSame(\app\common\service\support\SecretMask::MASK, $config['dingtalk']['secret']);
        self::assertSame(\app\common\service\support\SecretMask::MASK, $config['feishu']['secret']);
        self::assertSame(\app\common\service\support\SecretMask::MASK, $config['telegram']['token']);
        // 非密钥字段保持明文
        self::assertStringContainsString('oapi.dingtalk.com', $config['dingtalk']['webhook']);
        self::assertSame('123', $config['telegram']['chat_id']);
    }

    public function testSetConfigRejectsUnknownPlatform(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('未知的机器人平台');

        BotManager::setConfig(['default' => 'does-not-exist']);
    }

    public function testSetConfigPersistsDefault(): void
    {
        BotManager::setConfig(['default' => 'feishu']);

        self::assertSame('feishu', BotManager::config()['default']);
    }

    // ------------------------------------------------------------------
    // 发送成功 / 失败 / 未知平台
    // ------------------------------------------------------------------

    public function testSendViaOkDriverReturnsTrue(): void
    {
        DriverRegistry::register('bot', 'ok', OkBotDriver::class, '测试通道');

        self::assertTrue(BotManager::send('ok', '测试内容', 'text', '标题'));
    }

    public function testSendViaFailingDriverThrows(): void
    {
        DriverRegistry::register('bot', 'failing', FailBotDriver::class, '失败通道');
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('机器人调试通道不可用');

        BotManager::send('failing', '测试内容');
    }

    public function testSendUnknownChannelThrows(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('未知的机器人平台：nope');

        BotManager::send('nope', '测试内容');
    }

    public function testTestSendsThroughDefaultOkDriver(): void
    {
        DriverRegistry::register('bot', 'ok', OkBotDriver::class, '测试通道');
        \think\facade\Config::set(['bot' => ['default' => 'ok']], null);

        // test() 用默认通道发送，不抛异常即视为通道可用
        BotManager::test();

        self::assertTrue(true);
    }
}

/**
 * 机器人发送成功替身：固定返回 true。
 */
final class OkBotDriver extends BotDriver
{
    public function send(string $type, string $title, string $content): bool
    {
        $this->response = 'ok';
        return true;
    }
}

/**
 * 机器人发送失败替身：固定返回 false，并把错误信息写进 error。
 */
final class FailBotDriver extends BotDriver
{
    public function __construct(array $config = [])
    {
        $this->error = (string) ($config['error'] ?? '机器人调试通道不可用');
    }

    public function send(string $type, string $title, string $content): bool
    {
        return false;
    }
}
