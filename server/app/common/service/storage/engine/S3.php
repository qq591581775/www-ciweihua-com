<?php

declare(strict_types=1);

namespace app\common\service\storage\engine;

use Aws\S3\Exception\S3Exception;
use Aws\S3\S3Client;

/**
 * AWS SigV4 引擎（官方 SDK aws/aws-sdk-php）.
 *
 * 覆盖 AWS S3 / 华为 OBS / MinIO / 又拍云等 S3 兼容存储。
 * endpoint 留空按标准 AWS 域名推导；配置 endpoint 时既支持 virtual-host，
 * 也支持 path_style=true（把 bucket 放在路径里，MinIO / OBS 常用）。
 * service 默认 s3，region 默认 us-east-1。
 */
final class S3 extends BaseEngine
{
    private function client(): S3Client
    {
        $args = [
            'version'     => '2006-03-01',
            'region'      => $this->region(),
            'credentials' => [
                'key'    => (string) $this->cfg('access_key'),
                'secret' => (string) $this->cfg('secret_key'),
            ],
            'scheme'                    => 'https',
            'http'                      => ['timeout' => (int) $this->cfg('timeout', 30)],
            'use_path_style_endpoint'   => (bool) $this->cfg('path_style'),
        ];

        $endpoint = trim((string) $this->cfg('endpoint'));
        if ('' !== $endpoint) {
            if (!preg_match('#^https?://#i', $endpoint)) {
                $endpoint = 'https://' . $endpoint;
            }
            $args['endpoint'] = $endpoint;
        }

        return new S3Client($args);
    }

    private function region(): string
    {
        return (string) $this->cfg('region') ?: 'us-east-1';
    }

    public function url(string $key): string
    {
        $domain = rtrim((string) $this->cfg('domain'), '/');
        if ('' !== $domain) {
            return $domain . '/' . ltrim($this->objectKey($key), '/');
        }

        $endpoint = trim((string) $this->cfg('endpoint'));
        if ('' !== $endpoint) {
            if (!preg_match('#^https?://#i', $endpoint)) {
                $endpoint = 'https://' . $endpoint;
            }
            $endpoint = rtrim($endpoint, '/');
            if ((bool) $this->cfg('path_style')) {
                return $endpoint . '/' . $this->cfg('bucket') . '/' . $this->encodedKey($key);
            }

            return $endpoint . '/' . $this->encodedKey($key);
        }

        return 'https://' . $this->cfg('bucket') . '.s3.' . $this->region() . '.amazonaws.com/'
            . $this->encodedKey($key);
    }

    public function upload(string $localPath, string $savePath): array
    {
        $content = $this->readLocal($localPath);
        $key     = $this->objectKey($savePath);

        try {
            $this->client()->putObject([
                'Bucket'      => (string) $this->cfg('bucket'),
                'Key'         => $key,
                'Body'        => $content,
                'ContentType' => $this->contentType($savePath),
            ]);
        } catch (S3Exception $e) {
            $this->fail('S3 上传失败（HTTP ' . $e->getStatusCode() . '）：' . (string) $e->getMessage());
        } catch (\Throwable $e) {
            $this->fail('S3 上传失败：' . (string) $e->getMessage());
        }
        $this->error = '';

        return $this->result($savePath, strlen($content));
    }

    public function delete(string $key): bool
    {
        try {
            $this->client()->deleteObject([
                'Bucket' => (string) $this->cfg('bucket'),
                'Key'    => $this->objectKey($key),
            ]);
        } catch (S3Exception $e) {
            $this->fail('S3 删除失败（HTTP ' . $e->getStatusCode() . '）：' . (string) $e->getMessage());
        } catch (\Throwable $e) {
            $this->fail('S3 删除失败：' . (string) $e->getMessage());
        }
        $this->error = '';

        return true;
    }
}
