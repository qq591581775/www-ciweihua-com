<?php

declare(strict_types=1);

namespace tests\unit\common\service;

use app\common\exception\BusinessException;
use app\common\service\mail\MailDriver;
use app\common\service\mail\MailService;
use app\common\service\support\DriverRegistry;
use PHPUnit\Framework\TestCase;
use tests\TestCase as DbTestCase;
use think\facade\Cache;

/**
 * 邮件服务离线单测.
 *
 * 覆盖：驱动注册 / 配置读写（密钥打码 + 还原）/ 验证码收发 / 发送成功与失败分支。
 * 网络通道用注册进 DriverRegistry 的替身驱动（OkMailDriver / FailMailDriver）替代，
 * 不真实连接 SMTP；send() 内的日志落库由 tests\TestCase 的事务统一回滚。
 */
final class MailTest extends DbTestCase
{
    private const BASELINE = [
        'driver'    => 'log',
        'host'      => '',
        'port'      => 465,
        'user'      => '',
        'pass'      => '',
        'secure'    => 'ssl',
        'from'      => '',
        'from_name' => '',
        'timeout'   => 10,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        DriverRegistry::reset();
        MailService::boot();
        // 每个用例从干净基线起步，避免 setConfig 改写的 config() 快照污染后续用例
        \think\facade\Config::set(['mail' => self::BASELINE], null);
    }

    protected function tearDown(): void
    {
        DriverRegistry::reset();
        parent::tearDown();
    }

    // ------------------------------------------------------------------
    // 驱动注册
    // ------------------------------------------------------------------

    public function testBootRegistersAllDriversAndOptions(): void
    {
        $options = MailService::options();

        self::assertSame(
            ['log' => '调试通道', 'smtp' => 'SMTP', 'sendcloud' => 'SendCloud', 'mailgun' => 'Mailgun'],
            $options
        );
        foreach (['log', 'smtp', 'sendcloud', 'mailgun'] as $name) {
            self::assertTrue(DriverRegistry::has('mail', $name), $name . ' 应已注册');
        }
    }

    // ------------------------------------------------------------------
    // 配置读取
    // ------------------------------------------------------------------

    public function testConfigReflectsInjectedValues(): void
    {
        \think\facade\Config::set(['mail' => [
            'driver'    => 'smtp',
            'host'      => 'smtp.example.com',
            'port'      => 587,
            'secure'    => 'tls',
            'from'      => 'noreply@example.com',
            'from_name' => 'Movesay',
        ]], null);

        $config = MailService::config();

        self::assertSame('smtp', $config['driver']);
        self::assertSame('smtp.example.com', $config['host']);
        self::assertSame(587, $config['port']);
        self::assertSame('tls', $config['secure']);
        self::assertSame('noreply@example.com', $config['from']);
        self::assertSame('Movesay', $config['from_name']);
        // API 通道各自一组，且合并了默认值
        self::assertArrayHasKey('sendcloud', $config);
        self::assertArrayHasKey('mailgun', $config);
        self::assertSame('https://api.mailgun.net', $config['mailgun']['endpoint']);
    }

    public function testConfigFallsBackToLogDriver(): void
    {
        \think\facade\Config::set(['mail' => []], null);

        self::assertSame('log', MailService::config()['driver']);
    }

    // ------------------------------------------------------------------
    // 密钥打码 / 还原
    // ------------------------------------------------------------------

    public function testGetConfigMasksSecrets(): void
    {
        \think\facade\Config::set(['mail' => [
            'driver'    => 'smtp',
            'host'      => 'smtp.example.com',
            'pass'      => 'REAL-PASS',
            'sendcloud' => ['api_user' => 'u', 'api_key' => 'SC-KEY'],
            'mailgun'   => ['domain' => 'mg.example.com', 'api_key' => 'MG-KEY'],
        ]], null);

        $config = MailService::getConfig();

        self::assertSame(\app\common\service\support\SecretMask::MASK, $config['pass']);
        self::assertSame(\app\common\service\support\SecretMask::MASK, $config['sendcloud']['api_key']);
        self::assertSame(\app\common\service\support\SecretMask::MASK, $config['mailgun']['api_key']);
        // 非密钥字段保持明文
        self::assertSame('smtp.example.com', $config['host']);
        self::assertSame('u', $config['sendcloud']['api_user']);
        self::assertSame('mg.example.com', $config['mailgun']['domain']);
    }

    public function testSetConfigRejectsUnknownDriver(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('未知的邮件通道');

        MailService::setConfig(['driver' => 'does-not-exist']);
    }

    public function testSetConfigPersistsResolvedValues(): void
    {
        MailService::setConfig([
            'driver' => 'smtp',
            'host'   => 'mail.acme.com',
            'port'   => 2525,
            'pass'   => 'NEW-PASS',
        ]);

        $config = MailService::config();
        self::assertSame('smtp', $config['driver']);
        self::assertSame('mail.acme.com', $config['host']);
        self::assertSame(2525, $config['port']);
        self::assertSame('NEW-PASS', $config['pass']);
    }

    // ------------------------------------------------------------------
    // 发送成功 / 失败
    // ------------------------------------------------------------------

    public function testSendViaLogDriverSucceeds(): void
    {
        \think\facade\Config::set(['mail' => ['driver' => 'log']], null);

        // log 通道不连 SMTP，发送不应抛异常
        MailService::send('user@example.com', '主题', '<p>正文</p>');

        self::assertTrue(true);
    }

    public function testSendViaFailingDriverThrows(): void
    {
        DriverRegistry::register('mail', 'failing', FailMailDriver::class, '失败通道');
        \think\facade\Config::set(['mail' => ['driver' => 'failing']], null);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('SMTP 调试通道不可用');

        MailService::send('user@example.com', '主题', '<p>正文</p>');
    }

    public function testSendCodeInvalidEmailThrows(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('请输入正确的邮箱地址');

        MailService::sendCode('not-an-email', 'login');
    }

    // ------------------------------------------------------------------
    // 验证码：发送 / 校验 / 频控 / 错误上限
    // ------------------------------------------------------------------

    public function testSendCodeStoresCodeAndVerifySucceeds(): void
    {
        $email = 'code-' . uniqid() . '@example.com';
        $scene = 'login';

        $result = MailService::sendCode($email, $scene);
        self::assertSame(MailService::CODE_EXPIRE, $result['expire']);
        self::assertSame(MailService::SEND_INTERVAL, $result['interval']);

        $code = (string) Cache::get('mail:code:' . $scene . ':' . md5(strtolower($email)));
        self::assertMatchesRegularExpression('/^\d{6}$/', $code);

        self::assertTrue(MailService::verifyCode($email, $scene, $code));
    }

    public function testVerifyCodeWithoutSendingThrowsExpired(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('验证码已失效');

        MailService::verifyCode('never-' . uniqid() . '@example.com', 'login', '123456');
    }

    public function testSendCodeIntervalBlocksDuplicate(): void
    {
        $email = 'dup-' . uniqid() . '@example.com';
        $scene = 'register';

        MailService::sendCode($email, $scene);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('验证码已发送');

        MailService::sendCode($email, $scene);
    }

    public function testVerifyCodeWrongExhaustsThenExpires(): void
    {
        $email = 'wrong-' . uniqid() . '@example.com';
        $scene = 'login';

        MailService::sendCode($email, $scene);
        $code    = (string) Cache::get('mail:code:' . $scene . ':' . md5(strtolower($email)));
        $wrong   = $code === '000000' ? '111111' : '000000';

        // 前 4 次错误提示「验证码错误」
        for ($i = 1; $i <= MailService::MAX_ERROR - 1; $i++) {
            try {
                MailService::verifyCode($email, $scene, $wrong);
                self::fail('第 ' . $i . ' 次错误应抛异常');
            } catch (BusinessException $e) {
                self::assertStringContainsString('验证码错误', $e->getMessage());
            }
        }

        // 第 5 次达上限，提示过多并作废
        try {
            MailService::verifyCode($email, $scene, $wrong);
            self::fail('达上限应抛异常');
        } catch (BusinessException $e) {
            self::assertStringContainsString('错误次数过多', $e->getMessage());
        }

        // 作废后即便用正确验证码也不再有效
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('验证码已失效');
        MailService::verifyCode($email, $scene, $code);
    }
}

/**
 * 邮件发送失败替身：固定返回 false，并把错误信息写进 error。
 */
final class FailMailDriver extends MailDriver
{
    public function __construct(array $config = [])
    {
        $this->error = (string) ($config['error'] ?? 'SMTP 调试通道不可用');
    }

    public function send(string $to, string $subject, string $html): bool
    {
        return false;
    }
}
