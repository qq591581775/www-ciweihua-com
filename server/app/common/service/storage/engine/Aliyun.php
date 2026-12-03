<?php

declare(strict_types=1);

namespace app\common\service\storage\engine;

use OSS\OssClient;
use app\common\service\storage\signer\OssSigner;

/**
 * 阿里云 OSS 引擎（官方 SDK aliyuncs/oss-sdk-php）.
 *
 * endpoint 配置写「带 bucket 的访问域名」或完整 URL，如
 * https://mybucket.oss-cn-hangzhou.aliyuncs.com；留空时按 bucket.region.aliyuncs.com 推导。
 * putObject / deleteObject 全交给 SDK（签名、重试、报文组装由 SDK 负责）。
 *
 * postPolicy() 是 V4 PostObject 前端直传凭证，OSS SDK 未暴露该能力，保留自研 OssSigner。
 */
final class Aliyun extends BaseEngine
{
    private function client(): OssClient
    {
        $endpoint = $this->sdkEndpoint();
        $region   = (string) $this->cfg('region') ?: 'oss-cn-hangzhou';

        $client = new OssClient([
            'AccessKeyId'     => (string) $this->cfg('access_key'),
            'AccessKeySecret' => (string) $this->cfg('secret_key'),
            'Endpoint'        => $endpoint,
            'Region'          => $region,
            'UseSSL'          => 0 === strpos($endpoint, 'https://'),
            'ForcePathStyle'  => false,
        ]);
        $client->setTimeout((int) $this->cfg('timeout', 30));
        $client->setConnectTimeout((int) $this->cfg('timeout', 30));

        return $client;
    }

    /** 去掉 bucket 前缀的 SDK Endpoint（SDK 自己会拼 bucket 进去） */
    private function sdkEndpoint(): string
    {
        $endpoint = trim((string) $this->cfg('endpoint'));
        if ('' !== $endpoint) {
            if (!preg_match('#^https?://#i', $endpoint)) {
                $endpoint = 'https://' . $endpoint;
            }
            $parts  = parse_url($endpoint);
            $scheme = (string) ($parts['scheme'] ?? 'https');
            $host   = (string) ($parts['host'] ?? '');
            $path   = isset($parts['path']) ? rtrim($parts['path'], '/') : '';

            // 已带 bucket 前缀（mybucket.oss-...）时剥掉，交给 SDK 以 bucket 参数拼
            $bucket = (string) $this->cfg('bucket');
            if ('' !== $bucket && 0 === strpos($host, $bucket . '.')) {
                $host = substr($host, strlen($bucket) + 1);
            }

            return $scheme . '://' . $host . $path;
        }

        $region = (string) $this->cfg('region') ?: 'oss-cn-hangzhou';

        return 'https://' . $region . '.aliyuncs.com';
    }

    public function upload(string $localPath, string $savePath): array
    {
        $content = $this->readLocal($localPath);
        $key     = $this->objectKey($savePath);
        $bucket  = (string) $this->cfg('bucket');

        try {
            $this->client()->putObject($bucket, $key, $content, [
                OssClient::OSS_CONTENT_TYPE => $this->contentType($savePath),
            ]);
        } catch (\Throwable $e) {
            $this->fail('OSS 上传失败：' . (string) $e->getMessage());
        }
        $this->error = '';

        return $this->result($savePath, strlen($content));
    }

    public function delete(string $key): bool
    {
        $bucket = (string) $this->cfg('bucket');

        try {
            $this->client()->deleteObject($bucket, $this->objectKey($key));
        } catch (\Throwable $e) {
            $this->fail('OSS 删除失败：' . (string) $e->getMessage());
        }
        $this->error = '';

        return true;
    }

    /**
     * OSS V4 PostObject 直传凭证（前端表单直传用）.
     *
     * @param string           $key        目标 key，为空时只做目录级限制
     * @param array<int,mixed> $conditions 额外 policy 条件
     * @param int              $expire     过期时间（unix 秒），0 表示 30 分钟后
     * @return array<string,mixed>
     */
    public function postPolicy(string $key = '', array $conditions = [], int $expire = 0): array
    {
        $signer = new OssSigner((string) $this->cfg('access_key'), (string) $this->cfg('secret_key'));

        return $signer->postPolicy(
            '' === $key ? '' : $this->objectKey($key),
            $conditions,
            $expire > 0 ? $expire : time() + 1800,
            gmdate('Ymd\THis\Z'),
            (string) $this->cfg('region')
        );
    }
}