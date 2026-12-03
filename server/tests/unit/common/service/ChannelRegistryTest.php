<?php

declare(strict_types=1);

namespace tests\unit\common\service;

use app\common\service\bot\BotManager;
use app\common\service\integration\IntegrationService;
use app\common\service\mail\MailService;
use app\common\service\sms\SmsService;
use app\common\service\support\DriverRegistry;
use PHPUnit\Framework\TestCase;
use think\facade\Config;

/**
 * 多渠道注册与配置读取测试
 */
class ChannelRegistryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set([
            'sms' => [
                'default'   => 'aliyun',
                'sign'      => 'Movesay',
                'templates' => ['login' => 'SMS_001'],
                'aliyun'    => ['access_key_id' => 'ak', 'access_key_secret' => 'sk'],
            ],
            'mail' => [
                'driver' => 'smtp',
                'host'   => 'smtp.example.com',
                'port'   => 465,
                'user'   => 'robot@example.com',
                'pass'   => 'mail-secret',
                'from'   => 'robot@example.com',
                'sendcloud' => ['api_user' => 'sc', 'api_key' => 'sc-key', 'from' => 'a@b.c'],
                'mailgun'   => ['domain' => 'mg.example.com', 'api_key' => 'mg-key', 'from' => 'a@b.c'],
            ],
            'bot' => [
                'default' => 'feishu',
                'feishu'  => ['webhook' => 'https://open.feishu.cn/hook', 'secret' => 'fs-secret'],
                'telegram' => ['token' => '123:abc', 'chat_id' => '100'],
            ],
        ], null);
    }

    public function testSmsSupportsFourChannelsAndMasksSecret(): void
    {
        self::assertSame(
            ['log' => '调试通道', 'aliyun' => '阿里云短信', 'tencent' => '腾讯云短信', 'yunpian' => '云片短信'],
            SmsService::options()
        );

        $config = SmsService::getConfig();
        self::assertSame('aliyun', $config['default']);
        self::assertSame('SMS_001', $config['templates']['login']);
        self::assertSame('ak', $config['aliyun']['access_key_id']);
        self::assertSame('******', $config['aliyun']['access_key_secret']);
    }

    public function testMailSupportsSmtpAndApiChannels(): void
    {
        self::assertArrayHasKey('sendcloud', MailService::options());
        self::assertArrayHasKey('mailgun', MailService::options());

        $config = MailService::getConfig();
        self::assertSame('smtp', $config['driver']);
        self::assertSame('******', $config['pass']);
        self::assertSame('******', $config['sendcloud']['api_key']);
        self::assertSame('mg.example.com', $config['mailgun']['domain']);
    }

    public function testBotSupportsFourPlatforms(): void
    {
        self::assertSame(
            ['dingtalk' => '钉钉群机器人', 'feishu' => '飞书群机器人', 'entwechat' => '企业微信群机器人', 'telegram' => 'Telegram 机器人'],
            BotManager::options()
        );

        $config = BotManager::getConfig();
        self::assertSame('feishu', $config['default']);
        self::assertSame('******', $config['feishu']['secret']);
        self::assertSame('******', $config['telegram']['token']);
    }

    public function testIntegrationExposesAllAreas(): void
    {
        $options = IntegrationService::options();
        self::assertSame(['storage', 'sms', 'mail', 'bot'], array_keys($options['areas']));
        self::assertSame('云存储', $options['areas']['storage']['title']);
        self::assertArrayHasKey('telegram', $options['areas']['bot']['options']);
    }

    public function testDriverRegistryInstantiatesDriverWithoutConstructor(): void
    {
        DriverRegistry::reset();
        DriverRegistry::register('test', 'no_ctor', NoConstructorDriver::class, '无构造器');

        $driver = DriverRegistry::make('test', 'no_ctor', ['unused' => true]);
        self::assertInstanceOf(NoConstructorDriver::class, $driver);
    }
}
