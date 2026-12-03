<?php

declare(strict_types=1);

namespace app\common\service\storage\engine;

use Qcloud\Cos\Client;
use Qcloud\Cos\Exception\ServiceResponseException;

/**
 * 腾讯云 COS 引擎（官方 SDK qcloud/cos-sdk-v5）.
 *
 * endpoint 留空时按 {bucket}.cos.{region}.myqcloud.com 推导；
 * 也可直接配置带 scheme 的完整访问域名（含自定义 CDN 源站域名）。
 * putObject / deleteObject 全交给 SDK（签名、重试、报文组装由 SDK 负责）。
 */
final class Qcloud extends BaseEngine
{
    private function client(): Client
    {
        $region = (string) $this->cfg('region') ?: 'ap-guangzhou';
        $endpoint = trim((string) $this->cfg('endpoint'));
        if ('' !== $endpoint && !preg_match('#^https?://#i', $endpoint)) {
            $endpoint = 'https://' . $endpoint;
        }

        $args = [
            'region'          => $region,
            'scheme'          => 0 === strpos($endpoint, 'https://') ? 'https' : 'http',
            'credentials'     => [
                'secretId'  => (string) $this->cfg('access_key'),
                'secretKey' => (string) $this->cfg('secret_key'),
            ],
            'timeout'         => (int) $this->cfg('timeout', 30),
            'connect_timeout' => (int) $this->cfg('timeout', 30),
        ];
        if ('' !== $endpoint) {
            $args['endpoint'] = $endpoint;
        }

        return new Client($args);
    }

    public function upload(string $localPath, string $savePath): array
    {
        $content = $this->readLocal($localPath);
        $key     = $this->objectKey($savePath);
        $bucket  = (string) $this->cfg('bucket');

        try {
            $this->client()->putObject([
                'Bucket'      => $bucket,
                'Key'         => $key,
                'Body'        => $content,
                'ContentType' => $this->contentType($savePath),
            ]);
        } catch (ServiceResponseException $e) {
            $this->fail('COS 上传失败（HTTP ' . $e->getStatusCode() . '）：' . (string) $e->getMessage());
        } catch (\Throwable $e) {
            $this->fail('COS 上传失败：' . (string) $e->getMessage());
        }
        $this->error = '';

        return $this->result($savePath, strlen($content));
    }

    public function delete(string $key): bool
    {
        $bucket = (string) $this->cfg('bucket');

        try {
            $this->client()->deleteObject([
                'Bucket' => $bucket,
                'Key'    => $this->objectKey($key),
            ]);
        } catch (ServiceResponseException $e) {
            $this->fail('COS 删除失败（HTTP ' . $e->getStatusCode() . '）：' . (string) $e->getMessage());
        } catch (\Throwable $e) {
            $this->fail('COS 删除失败：' . (string) $e->getMessage());
        }
        $this->error = '';

        return true;
    }
}