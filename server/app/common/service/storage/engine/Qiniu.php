<?php

declare(strict_types=1);

namespace app\common\service\storage\engine;

use Qiniu\Auth;
use Qiniu\Config;
use Qiniu\Storage\BucketManager;
use Qiniu\Storage\UploadManager;
use Qiniu\Zone;

/**
 * 七牛云 Kodo 引擎（官方 SDK qiniu/php-sdk）.
 *
 * 上传走 UploadManager::put（SDK 内部拼 multipart 并签名），
 * 删除走 BucketManager::delete（QBox 管理凭证由 SDK 生成）。
 * 上传 host / 区域由 Qiniu\Config + Zone 决定。
 */
final class Qiniu extends BaseEngine
{
    private function auth(): Auth
    {
        return new Auth((string) $this->cfg('access_key'), (string) $this->cfg('secret_key'));
    }

    private function config(): Config
    {
        $config = new Config();
        $config->useHTTPS = true;

        $region = (string) $this->cfg('region');
        $zone = match (true) {
            str_contains($region, 'z2') || str_contains($region, '华南') => Zone::zonez2(),
            str_contains($region, 'z1') || str_contains($region, '华北') => Zone::zonez1(),
            str_contains($region, 'na') || str_contains($region, '北美') => Zone::zoneNa0(),
            default => Zone::zonez0(),
        };
        $config->zone = $zone;

        return $config;
    }

    public function upload(string $localPath, string $savePath): array
    {
        $content = $this->readLocal($localPath);
        $key     = $this->objectKey($savePath);
        $bucket  = (string) $this->cfg('bucket');

        $token = $this->auth()->uploadToken($bucket, $key, 3600);
        $mgr   = new UploadManager($this->config());

        [$result, $error] = $mgr->put($token, $key, $content, null, $this->contentType($savePath));
        if (null !== $error) {
            $this->fail('七牛上传失败（HTTP ' . (int) $error->code() . '）：' . (string) $error->message());
        }
        $this->error = '';

        return $this->result($savePath, strlen($content));
    }

    public function delete(string $key): bool
    {
        $bucket = (string) $this->cfg('bucket');
        $mgr    = new BucketManager($this->auth());

        // rsPost 返回 [response, error]，成功时 error 为 null
        [, $error] = $mgr->delete($bucket, $this->objectKey($key));
        if (null !== $error) {
            $this->fail('七牛删除失败（HTTP ' . (int) $error->code() . '）：' . (string) $error->message());
        }
        $this->error = '';

        return true;
    }
}