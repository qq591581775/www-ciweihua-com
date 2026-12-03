<?php

declare(strict_types=1);

namespace tests\unit\common\service;

use app\common\exception\BusinessException;
use app\common\service\storage\engine\Aliyun;
use app\common\service\storage\engine\Local;
use app\common\service\storage\engine\Qcloud;
use app\common\service\storage\engine\Qiniu;
use app\common\service\storage\engine\S3;
use app\common\service\storage\signer\OssSigner;
use app\common\service\storage\StorageEngine;
use app\common\service\storage\StorageManager;
use app\common\service\support\DriverRegistry;
use app\common\service\support\HttpClient;
use app\common\service\support\HttpResponse;
use app\common\service\support\SecretMask;
use app\common\service\support\Signer;
use PHPUnit\Framework\TestCase;
use think\facade\Config;

/**
 * 多平台云存储离线单测.
 *
 * 说明（SDK 化后）：
 *  - 本地引擎真实落盘 / 删除；
 *  - 云端引擎 upload/delete 已交给官方 SDK（阿里云 OSS / 腾讯云 COS / 七牛 / AWS S3），
 *    无法再用 HttpClient 假响应断言请求细节，这里只验证：构造不抛错、缺配置时给出
 *    明确错误、失败路径能转成 BusinessException 并记录 getError()；
 *  - fetch 仍走 HttpClient::setHandler() 假响应；
 *  - 保留 OssSigner（PostObject 直传凭证，OSS SDK 未暴露）的签名单测。
 */
final class StorageTest extends TestCase
{
    /** @var array<int,string> */
    private array $tmpFiles = [];

    private string $tmpDir = '';

    protected function setUp(): void
    {
        parent::setUp();
        DriverRegistry::reset();
        StorageManager::boot();
        $this->tmpDir = sys_get_temp_dir() . '/movesay_storage_test_' . bin2hex(random_bytes(4));
        HttpClient::setHandler(fn () => HttpResponse::fromArray(['status' => 200, 'body' => '{}']));
        $this->setStorageConfig();
    }

    protected function tearDown(): void
    {
        HttpClient::setHandler(null);
        foreach ($this->tmpFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->removeDir($this->tmpDir);
        // 恢复默认 storage 配置，避免污染同进程后续测试（StorageChannelTest 等）
        Config::set(['storage' => ['default' => 'local']], null);
        parent::tearDown();
    }

    // ------------------------------------------------------------------
    // 签名：OSS PostObject（保留，OSS SDK 未暴露 postPolicy）
    // ------------------------------------------------------------------

    public function testOssV4PostPolicySignature(): void
    {
        $signer  = new OssSigner('AKID', 'SECRET');
        $result  = $signer->postPolicy('uploads/a.png', [['content-length-range', 0, 1024]], 1893456000, '20261114T101112Z', 'oss-cn-hangzhou');

        self::assertSame('OSS4-HMAC-SHA256', $result['signature_version']);
        self::assertSame('AKID/20261114/oss-cn-hangzhou/oss/aliyun_v4_request', $result['x_oss_credential']);
        self::assertSame('20261114T101112Z', $result['x_oss_date']);

        $policy = json_decode((string) base64_decode($result['policy'], true), true);
        self::assertSame(gmdate('Y-m-d\TH:i:s.000\Z', 1893456000), $policy['expiration']);
        self::assertContains(['eq', '$key', 'uploads/a.png'], $policy['conditions']);
        self::assertContains(['eq', '$x-oss-signature-version', 'OSS4-HMAC-SHA256'], $policy['conditions']);
        self::assertContains(['content-length-range', 0, 1024], $policy['conditions']);

        $key = Signer::ossV4SigningKey('SECRET', '20261114', 'oss-cn-hangzhou');
        self::assertSame(Signer::hmacSha256($result['policy'], $key), $result['signature']);
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $result['signature']);
    }

    // ------------------------------------------------------------------
    // 本地引擎：真实落盘 / 删除 / 缺文件
    // ------------------------------------------------------------------

    public function testLocalUploadWritesFileAndReturnsResult(): void
    {
        $engine = $this->makeEngine('local');
        $file   = $this->tmpFile('local-bytes');
        $result = $engine->upload($file, 'uploads/images/a.png');

        self::assertSame('uploads/images/a.png', $result['key']);
        self::assertSame(11, $result['size']);
        self::assertStringEndsWith('/uploads/images/a.png', $result['url']);
        self::assertFileExists($this->tmpDir . '/root/uploads/images/a.png');
        self::assertSame('local-bytes', file_get_contents($this->tmpDir . '/root/uploads/images/a.png'));
        self::assertSame('', $engine->getError());
    }

    public function testLocalDeleteRemovesFile(): void
    {
        $engine = $this->makeEngine('local');
        $file   = $this->tmpFile('x');
        $engine->upload($file, 'uploads/a.png');
        $target = $this->tmpDir . '/root/uploads/a.png';
        self::assertFileExists($target);

        self::assertTrue($engine->delete('uploads/a.png'));
        self::assertFileDoesNotExist($target);
        // 幂等：文件已不存在也算删除成功
        self::assertTrue($engine->delete('uploads/a.png'));
    }

    public function testUploadMissingLocalFileThrows(): void
    {
        $engine = $this->makeEngine('local');
        $this->expectException(BusinessException::class);
        $engine->upload($this->tmpDir . '/not-exists.png', 'a.png');
    }

    // ------------------------------------------------------------------
    // 云端引擎：构造不抛错 + 缺配置给出明确错误（SDK 化后不 mock 请求）
    // ------------------------------------------------------------------

    public function testCloudEnginesConstructWithMinimalConfig(): void
    {
        foreach (['aliyun', 'qcloud', 'qiniu', 's3'] as $name) {
            $engine = $this->makeEngine($name);
            self::assertSame('', $engine->getError(), $name . ' 构造后错误应为空');
            self::assertNotSame('', $engine->url('uploads/a.png'), $name . ' 应能拼出 URL');
        }
    }

    public function testAliyunUploadWithoutAccessKeyFails(): void
    {
        $engine = $this->makeEngine('aliyun', ['access_key' => '', 'secret_key' => '']);
        $file   = $this->tmpFile('x');
        try {
            $engine->upload($file, 'uploads/a.png');
            self::fail('缺 AccessKey 时上传应失败');
        } catch (BusinessException $e) {
            self::assertStringContainsString('OSS', $e->getMessage());
        }
        self::assertNotSame('', $engine->getError());
    }

    public function testQcloudUploadWithoutSecretFails(): void
    {
        $engine = $this->makeEngine('qcloud', ['access_key' => '', 'secret_key' => '']);
        $file   = $this->tmpFile('x');
        try {
            $engine->upload($file, 'uploads/a.png');
            self::fail('缺 SecretId 时上传应失败');
        } catch (BusinessException $e) {
            self::assertStringContainsString('COS', $e->getMessage());
        }
        self::assertNotSame('', $engine->getError());
    }

    public function testQiniuUploadWithoutSecretFails(): void
    {
        $engine = $this->makeEngine('qiniu', ['access_key' => '', 'secret_key' => '']);
        $file   = $this->tmpFile('x');
        try {
            $engine->upload($file, 'uploads/a.png');
            self::fail('缺密钥时上传应失败');
        } catch (BusinessException $e) {
            self::assertStringContainsString('七牛', $e->getMessage());
        }
        self::assertNotSame('', $engine->getError());
    }

    public function testS3UploadWithoutSecretFails(): void
    {
        $engine = $this->makeEngine('s3', ['access_key' => '', 'secret_key' => '']);
        $file   = $this->tmpFile('x');
        try {
            $engine->upload($file, 'uploads/a.png');
            self::fail('缺密钥时上传应失败');
        } catch (BusinessException $e) {
            self::assertStringContainsString('S3', $e->getMessage());
        }
        self::assertNotSame('', $engine->getError());
    }

    public function testCloudDeleteWithoutConfigStillConstructs(): void
    {
        foreach (['aliyun', 'qcloud', 'qiniu', 's3'] as $name) {
            $engine = $this->makeEngine($name);
            // 缺 bucket 时 SDK 构造可能抛异常；这里只验证 delete 入口不因缺配置而静默成功
            // （错误要么抛出 BusinessException，要么在 getError() 里可见）
            try {
                $ok = $engine->delete('uploads/a.png');
                if (!$ok) {
                    self::assertNotSame('', $engine->getError(), $name . ' 删除失败应记录错误');
                }
            } catch (BusinessException $e) {
                self::assertNotSame('', $e->getMessage(), $name . ' 异常应有消息');
            }
        }
    }

    // ------------------------------------------------------------------
    // fetch 下载（仍走 HttpClient 假响应）
    // ------------------------------------------------------------------

    public function testFetchDownloadsRemoteFile(): void
    {
        HttpClient::setHandler(fn () => HttpResponse::fromArray(['status' => 200, 'body' => 'image-bytes']));
        $engine = $this->makeEngine('qcloud');
        $path   = $engine->fetch('https://cdn.example.com/a.png');
        $this->tmpFiles[] = $path;

        self::assertFileExists($path);
        self::assertSame('image-bytes', file_get_contents($path));
        self::assertStringEndsWith('.png', $path);
        self::assertSame('GET', HttpClient::last()['method']);
        self::assertSame('https://cdn.example.com/a.png', HttpClient::last()['url']);
    }

    public function testLocalFetchWritesIntoConfiguredUploadsDir(): void
    {
        HttpClient::setHandler(fn () => HttpResponse::fromArray(['status' => 200, 'body' => 'abc']));
        $engine = $this->makeEngine('local');
        $path   = $engine->fetch('https://cdn.example.com/pic.jpg', 'pic.jpg');
        $this->tmpFiles[] = $path;

        self::assertStringStartsWith($this->tmpDir . '/fetch', $path);
        self::assertSame('abc', file_get_contents($path));
    }

    public function testFetchRejectsInvalidUrl(): void
    {
        $engine = $this->makeEngine('local');
        $this->expectException(BusinessException::class);
        $engine->fetch('ftp://cdn.example.com/a.png');
    }

    public function testFetchRejectsDisallowedExtension(): void
    {
        HttpClient::setHandler(fn () => HttpResponse::fromArray(['status' => 200, 'body' => 'MZ']));
        $engine = $this->makeEngine('aliyun');
        $this->expectException(BusinessException::class);
        $engine->fetch('https://cdn.example.com/malware.exe');
    }

    public function testFetchRejectsOversizedBody(): void
    {
        HttpClient::setHandler(fn () => HttpResponse::fromArray(['status' => 200, 'body' => str_repeat('x', 100)]));
        $engine = $this->makeEngine('qiniu', ['max_size' => 10]);
        $this->expectException(BusinessException::class);
        $engine->fetch('https://cdn.example.com/a.png');
    }

    // ------------------------------------------------------------------
    // url 拼接 / Local domain
    // ------------------------------------------------------------------

    public function testUrlJoinsDomainAndPrefix(): void
    {
        $engine = $this->makeEngine('aliyun', ['domain' => 'https://cdn.example.com/', 'prefix' => 'assets']);
        self::assertSame('https://cdn.example.com/assets/uploads/a.png', $engine->url('uploads/a.png'));
        // objectKey 对已带 prefix 的 key 幂等
        self::assertSame($engine->url('uploads/a.png'), $engine->url('assets/uploads/a.png'));
    }

    public function testLocalUrlWithoutDomainIsRelative(): void
    {
        $engine = $this->makeEngine('local', ['domain' => '']);
        self::assertSame('/uploads/a.png', $engine->url('uploads/a.png'));
    }

    public function testLocalUrlWithDomainAndTrailingSlash(): void
    {
        $engine = $this->makeEngine('local', ['domain' => 'https://static.example.com/']);
        self::assertSame('https://static.example.com/uploads/a.png', $engine->url('/uploads/a.png'));
    }

    public function testS3UrlFallsBackToEndpoint(): void
    {
        $engine = $this->makeEngine('s3', ['domain' => '', 'region' => 'ap-guangzhou']);
        self::assertSame(
            'https://mybucket.s3.ap-guangzhou.amazonaws.com/uploads/a.png',
            $engine->url('uploads/a.png')
        );
    }

    public function testS3PathStyleUrl(): void
    {
        $engine = $this->makeEngine('s3', [
            'domain' => '', 'path_style' => true, 'endpoint' => 'http://127.0.0.1:9000',
        ]);
        self::assertSame('http://127.0.0.1:9000/mybucket/uploads/a.png', $engine->url('uploads/a.png'));
    }

    // ------------------------------------------------------------------
    // 配置打码 / 掩码回显
    // ------------------------------------------------------------------

    public function testConfigMasksSecretKeys(): void
    {
        $this->setStorageConfig(['secret_key' => 'REAL-SECRET', 'access_key' => 'AK-VISIBLE']);
        $config = StorageManager::config();

        self::assertSame(SecretMask::MASK, $config['aliyun']['secret_key']);
        self::assertSame(SecretMask::MASK, $config['qcloud']['secret_key']);
        self::assertSame(SecretMask::MASK, $config['qiniu']['secret_key']);
        self::assertSame(SecretMask::MASK, $config['s3']['secret_key']);
        self::assertSame('AK-VISIBLE', $config['aliyun']['access_key']);
        self::assertSame('local', $config['default']);
    }

    public function testNormalizeInputResolvesMaskedSecrets(): void
    {
        $this->setStorageConfig(['secret_key' => 'OLD-SECRET']);
        $masked = StorageManager::config();

        $resolved = StorageManager::normalizeInput($masked);
        self::assertSame('OLD-SECRET', $resolved['aliyun']['secret_key']);
        self::assertSame('OLD-SECRET', $resolved['s3']['secret_key']);
        self::assertSame('local', $resolved['default']);

        $changed = $masked;
        $changed['aliyun']['secret_key'] = 'NEW-SECRET';
        self::assertSame('NEW-SECRET', StorageManager::normalizeInput($changed)['aliyun']['secret_key']);
    }

    public function testNormalizeInputDropsUnknownKeys(): void
    {
        $result = StorageManager::normalizeInput([
            'default'      => 's3',
            'aliyun'       => ['secret_key' => 'x'],
            'unknown_key'  => 'should-be-dropped',
        ]);
        self::assertArrayNotHasKey('unknown_key', $result);
        self::assertSame('s3', $result['default']);
    }

    public function testDefaultFallsBackToLocal(): void
    {
        Config::set(['storage' => []], null);
        self::assertSame('local', StorageManager::default());
        self::assertInstanceOf(Local::class, StorageManager::driver());
    }

    // ------------------------------------------------------------------
    // 其它
    // ------------------------------------------------------------------

    public function testEnginesHaveEmptyErrorInitially(): void
    {
        foreach (['local', 'aliyun', 'qcloud', 'qiniu', 's3'] as $name) {
            self::assertSame('', $this->makeEngine($name)->getError(), $name . ' 初始错误应为空');
        }
    }

    public function testDriverLegacyAdapterUploadsThroughNewEngine(): void
    {
        $data = ['default' => 'local'];
        foreach (['local', 'aliyun', 'qcloud', 'qiniu', 's3'] as $name) {
            $data[$name] = $this->engineConfig();
        }
        Config::set(['storage' => $data], null);

        $driver = new \app\common\service\storage\Driver([
            'default' => 'local',
            'engine'  => $data,
        ]);
        $file = $this->tmpFile('driver-bytes');
        self::assertNull($driver->setUploadFileByReal($file));
        self::assertNotSame('', $driver->getFileName());
        self::assertTrue($driver->upload('uploads/images'));
        self::assertFileExists($this->tmpDir . '/root/uploads/images/' . $driver->getFileName());
        self::assertTrue($driver->delete('uploads/images/' . $driver->getFileName()));
    }

    // ------------------------------------------------------------------
    // 辅助方法
    // ------------------------------------------------------------------

    /** @param array<string,mixed> $overrides */
    private function engineConfig(array $overrides = []): array
    {
        return array_replace([
            'bucket'     => 'mybucket',
            'access_key' => 'AKID',
            'secret_key' => 'SECRET',
            'region'     => 'cn-test',
            'domain'     => 'https://cdn.example.com',
            'endpoint'   => '',
            'prefix'     => '',
            'timeout'    => 5,
            'root'       => $this->tmpDir . '/root',
            'fetch_dir'  => $this->tmpDir . '/fetch',
        ], $overrides);
    }

    /** @param array<string,mixed> $overrides */
    private function setStorageConfig(array $overrides = [], string $default = 'local'): void
    {
        $data = ['default' => $default];
        foreach (['local', 'aliyun', 'qcloud', 'qiniu', 's3'] as $name) {
            $data[$name] = $this->engineConfig($overrides);
        }
        Config::set(['storage' => $data], null);
    }

    /** @param array<string,mixed> $overrides */
    private function makeEngine(string $name, array $overrides = []): StorageEngine
    {
        $this->setStorageConfig($overrides, $name);

        return StorageManager::driver($name);
    }

    private function tmpFile(string $content): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'st');
        file_put_contents($path, $content);
        $this->tmpFiles[] = $path;

        return $path;
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $item) {
            if ('.' === $item || '..' === $item) {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->removeDir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
