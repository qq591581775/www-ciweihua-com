<?php

declare(strict_types=1);

namespace app\common\service\storage\engine;

/**
 * 本地文件引擎.
 *
 * 文件落在 public/ 下（相对 key 即 public 下的路径）；domain 未配置时 url()
 * 返回以 / 开头的相对路径，由 SysFileLogic::getFileUrl() 补当前站点域名。
 * fetch() 用 HttpClient 下载远程资源到 public/uploads，并校验大小与扩展名。
 *
 * 构造器签名与云引擎一致（array $config = []），StorageManager / Driver 可一律按「带配置」实例化。
 */
final class Local extends BaseEngine
{
    public function __construct(array $config = [])
    {
        parent::__construct($config);
    }

    /** 上传：把本地文件复制到 root + key */
    public function upload(string $localPath, string $savePath): array
    {
        if ('' === $localPath || !is_file($localPath)) {
            $this->fail('本地文件不存在或不可读：' . $localPath);
        }

        $key    = $this->objectKey($savePath);
        $target = $this->localRoot() . '/' . $key;
        $dir    = dirname($target);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            $this->fail('创建上传目录失败：' . $dir);
        }
        if (!@copy($localPath, $target)) {
            $this->fail('文件复制失败：' . $target);
        }

        $this->error = '';

        return $this->result($savePath, (int) filesize($target));
    }

    /** 抓取远程资源到 public/uploads（可用 fetch_dir / root 配置覆盖目录） */
    public function fetch(string $url, ?string $key = null): string
    {
        $dir = (string) $this->cfg('fetch_dir');
        if ('' === $dir) {
            $dir = $this->localRoot() . '/uploads';
        }

        return $this->downloadTo($url, $key, $dir);
    }

    /** 删除本地文件（文件本身不存在视为成功） */
    public function delete(string $key): bool
    {
        $path = $this->localRoot() . '/' . $this->objectKey($key);
        if (!is_file($path)) {
            return true;
        }
        if (!@unlink($path)) {
            $this->fail('删除本地文件失败：' . $path);
        }
        $this->error = '';

        return true;
    }

    /** domain 为空返回相对路径，配置了域名则拼完整 URL */
    public function url(string $key): string
    {
        $domain = rtrim((string) $this->cfg('domain'), '/');
        $path   = ltrim($this->objectKey($key), '/');

        return '' === $domain ? '/' . $path : $domain . '/' . $path;
    }
}
