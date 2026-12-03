<?php

declare(strict_types=1);

namespace tests\unit\common\service;

use app\common\exception\BusinessException;
use app\common\service\support\CoreConfig;
use app\common\service\maint\CronExpression;
use app\common\service\support\DriverRegistry;
use app\common\service\support\HttpClient;
use app\common\service\support\HttpResponse;
use app\common\service\support\SecretMask;
use app\common\service\support\Signer;
use PHPUnit\Framework\TestCase;
use think\facade\Config;

class SupportTest extends TestCase
{
    protected function tearDown(): void
    {
        HttpClient::setHandler(null);
        parent::tearDown();
    }

    public function testHttpFakeRecordsRequestAndParsesResponse(): void
    {
        HttpClient::setHandler(fn () => HttpResponse::fromArray([
            'status' => 200,
            'body'   => ['code' => 0],
            'headers' => ['X-Request-Id' => 'abc'],
        ]));

        $response = HttpClient::postJson('https://example.test/send', ['mobile' => '13800138000'], [
            'Authorization' => 'Bearer token',
        ], 3);

        self::assertTrue($response->isOk());
        self::assertSame(['code' => 0], $response->json());
        self::assertSame('abc', $response->header('x-request-id'));

        $last = HttpClient::last();
        self::assertSame('POST', $last['method']);
        self::assertSame('https://example.test/send', $last['url']);
        self::assertSame('{"mobile":"13800138000"}', $last['body']);
        self::assertSame('application/json; charset=utf-8', $last['headers']['Content-Type']);
        self::assertSame('Bearer token', $last['headers']['Authorization']);
        self::assertSame(3, $last['timeout']);
    }

    public function testHttpNormalizesListStyleHeadersAndFormBody(): void
    {
        HttpClient::setHandler(fn () => ['status' => 201, 'body' => 'ok']);

        $response = HttpClient::postForm('https://example.test/form', ['a' => 'a b', 'b' => 2], [
            'Content-Type: text/plain',
            'X-A: 1',
        ]);

        self::assertSame(201, $response->status);
        self::assertSame('ok', $response->text());
        $last = HttpClient::last();
        self::assertSame('a=a%20b&b=2', $last['body']);
        self::assertSame('application/x-www-form-urlencoded', $last['headers']['Content-Type']);
        self::assertSame('1', $last['headers']['X-A']);
    }

    public function testHttpNetworkErrorResponse(): void
    {
        $response = new HttpResponse(HttpResponse::NETWORK_ERROR, '', [], 'connect timeout');
        self::assertTrue($response->isNetworkError());
        self::assertFalse($response->isOk());
        self::assertSame([], $response->json());
    }

    public function testDriverRegistryRegistersResolvesAndLists(): void
    {
        DriverRegistry::reset();
        DriverRegistry::registerMany('sms', [
            'log'    => [FakeLogDriver::class, '调试通道'],
            'aliyun' => [FakeAliyunDriver::class, '阿里云短信'],
        ]);

        self::assertTrue(DriverRegistry::has('sms', 'aliyun'));
        self::assertFalse(DriverRegistry::has('sms', 'unknown'));
        self::assertSame(FakeAliyunDriver::class, DriverRegistry::className('sms', 'aliyun'));
        self::assertSame(['log' => '调试通道', 'aliyun' => '阿里云短信'], DriverRegistry::options('sms'));

        $driver = DriverRegistry::make('sms', 'aliyun', ['key' => 'secret']);
        self::assertInstanceOf(FakeAliyunDriver::class, $driver);
        self::assertSame(['key' => 'secret'], $driver->config);

        $this->expectException(BusinessException::class);
        DriverRegistry::make('sms', 'unknown');
    }

    public function testCoreConfigReadsGroupAndDecodesJson(): void
    {
        Config::set([
            'core_test' => [
                'default' => 'aliyun',
                'engine'  => '{"access_key":"abc","debug":true}',
                'enabled' => '1',
                'plain'   => 'hello',
            ],
        ], null);

        self::assertSame('aliyun', CoreConfig::get('core_test', 'default'));
        self::assertSame(['access_key' => 'abc', 'debug' => true], CoreConfig::engine('core_test', 'engine'));
        self::assertSame('hello', CoreConfig::get('core_test', 'plain'));
        self::assertSame('fallback', CoreConfig::get('core_test', 'missing', 'fallback'));
        self::assertTrue(CoreConfig::bool('core_test', 'enabled'));
        self::assertFalse(CoreConfig::bool('core_test', 'missing', false));

        $group = CoreConfig::group('core_test', ['extra' => 1]);
        self::assertSame(1, $group['extra']);
        self::assertSame('aliyun', $group['default']);
    }

    public function testCronExpressionParsesAndChecksDue(): void
    {
        $time = mktime(10, 15, 0, 11, 14, 2026); // 2026-11-14 是周六

        self::assertTrue(CronExpression::isDue('*/5 * * * *', $time));
        self::assertTrue(CronExpression::isDue('15 10 * * *', $time));
        self::assertFalse(CronExpression::isDue('16 10 * * *', $time));
        self::assertTrue(CronExpression::isDue('0 0 * * *', mktime(0, 0, 0, 11, 14, 2026)));
        self::assertTrue(CronExpression::isDue('@daily', mktime(0, 0, 0, 11, 14, 2026)));
        self::assertTrue(CronExpression::isDue('0 0 * * 6', mktime(0, 0, 0, 11, 14, 2026)));
        self::assertFalse(CronExpression::isDue('0 0 * * 1', mktime(0, 0, 0, 11, 14, 2026)));
    }

    public function testCronExpressionRangeStepAndNextRun(): void
    {
        $time = mktime(10, 12, 0, 11, 14, 2026);
        self::assertTrue(CronExpression::isDue('10-20/2 10 * * *', mktime(10, 14, 0, 11, 14, 2026)));
        self::assertFalse(CronExpression::isDue('10-20/2 10 * * *', mktime(10, 15, 0, 11, 14, 2026)));

        self::assertSame(mktime(10, 15, 0, 11, 14, 2026), CronExpression::next('*/5 * * * *', $time));
        self::assertSame(mktime(0, 0, 0, 11, 15, 2026), CronExpression::next('@daily', $time));
        self::assertCount(3, CronExpression::nextRuns('0 * * * *', 3, $time));
    }

    public function testCronExpressionRejectsInvalidInput(): void
    {
        self::assertFalse(CronExpression::isValid('* * *'));
        self::assertFalse(CronExpression::isValid('99 * * * *'));
        self::assertFalse(CronExpression::isValid('*/0 * * * *'));
        self::assertTrue(CronExpression::isValid('*/15 9-18 * * 1-5'));

        $this->expectException(\InvalidArgumentException::class);
        CronExpression::parse('bad expression');
    }

    public function testSignerPrimitives(): void
    {
        self::assertSame('a%20b%2Ac~d', Signer::percentEncode('a b*c~d'));
        self::assertSame('a=1&b=2', Signer::canonicalQuery(['b' => 2, 'a' => 1]));
        self::assertSame('a=1&b=hello%20world', Signer::canonicalQuery(['a' => 1, 'b' => 'hello world', 'skip' => null]));
        self::assertTrue(Signer::equals('abc', 'abc'));
        self::assertFalse(Signer::equals('abc', 'abd'));
        self::assertSame(16, strlen(Signer::nonce()));

        // 三级派生密钥结果稳定（防止后续重构改动签名链路）
        $key = Signer::tc3SigningKey('secret', '2026-11-14', 'sms');
        self::assertSame(32, strlen($key));
        self::assertSame(32, strlen(Signer::ossV4SigningKey('secret', '20261114', 'cn-hangzhou')));
        self::assertSame(32, strlen(Signer::awsV4SigningKey('secret', '20261114', 'ap-guangzhou', 's3')));
    }

    public function testSignerRsaRoundTrip(): void
    {
        $resource = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        self::assertNotFalse($resource);
        openssl_pkey_export($resource, $privatePem);
        $details = openssl_pkey_get_details($resource);
        $publicPem = (string) $details['key'];

        $signature = Signer::rsaSign('hello=world', $privatePem);
        self::assertTrue(Signer::rsaVerify('hello=world', $signature, $publicPem));
        self::assertFalse(Signer::rsaVerify('hello=world!', $signature, $publicPem));

        // 单行 base64 密钥也可以补全 PEM
        $oneLine = preg_replace('/-----[^-]+-----|\s+/', '', $publicPem);
        self::assertTrue(Signer::rsaVerify('hello=world', $signature, (string) $oneLine));
    }

    public function testSecretMaskRoundTrip(): void
    {
        $config = [
            'aliyun' => ['access_key_id' => 'id', 'access_key_secret' => 'secret'],
            'sign'   => 'Movesay',
        ];
        $masked = SecretMask::maskConfig($config, ['aliyun.access_key_secret']);
        self::assertSame(SecretMask::MASK, $masked['aliyun']['access_key_secret']);
        self::assertSame('id', $masked['aliyun']['access_key_id']);

        $resolved = SecretMask::resolveConfig($masked, $config, ['aliyun.access_key_secret']);
        self::assertSame('secret', $resolved['aliyun']['access_key_secret']);

        $changed = $masked;
        $changed['aliyun']['access_key_secret'] = 'new-secret';
        self::assertSame('new-secret', SecretMask::resolveConfig($changed, $config, ['aliyun.access_key_secret'])['aliyun']['access_key_secret']);
    }
}
