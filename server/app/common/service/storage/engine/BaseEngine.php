<?php

declare(strict_types=1);

namespace app\common\service\storage\engine;

use app\common\exception\BusinessException;
use app\common\service\storage\StorageEngine;
use app\common\service\support\HttpClient;
use app\common\service\support\HttpResponse;
use app\common\service\support\Signer;

/**
 * 存储引擎公共基类.
 *
 * 抽出各引擎共用的部分：配置默认值、错误收集、对象 key 规范化（含 prefix 幂等）、
 * URL 拼接、远程资源抓取、统一的网络调用与响应校验。子类只需关心各自的签名与报文。
 */
abstract class BaseEngine implements StorageEngine
{
    /** 后台配置 storage.<engine> 的通用字段与缺省值 */
    public const DEFAULTS = [
        'bucket'       => '',
        'access_key'   => '',
        'secret_key'   => '',
        'region'       => '',
        'domain'       => '',
        'endpoint'     => '',
        'prefix'       => '',
        'path_style'   => false,
        'service'      => 's3',
        'sign_version' => 'v1',
        'upload_host'  => 'https://upload.qiniup.com',
        'rs_host'      => 'https://rs.qiniuapi.com',
        'timeout'      => 30,
        'max_size'     => 52428800,
        'allow_ext'    => [],
        'fetch_dir'    => '',
        'root'         => '',
    ];

    /** fetch 允许落盘的扩展名（可通过 allow_ext 配置覆盖） */
    protected const ALLOW_EXT = [
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'ico', 'svg',
        'mp4', 'avi', 'mov', 'mkv', 'webm', 'mp3', 'wav', 'm4a',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv',
        'txt', 'zip', 'rar', '7z', 'json',
    ];

    /** @var array<string,mixed> */
    protected array $config;

    protected string $error = '';

    public function __construct(array $config = [])
    {
        $this->config = array_replace(self::DEFAULTS, $config);
    }

    public function getError(): string
    {
        return $this->error;
    }

    /** 通用 URL：domain + prefix + key；domain 为空时返回以 / 开头的相对路径 */
    public function url(string $key): string
    {
        $domain = rtrim((string) $this->cfg('domain'), '/');
        $path   = ltrim($this->objectKey($key), '/');

        return '' === $domain ? '/' . $path : $domain . '/' . $path;
    }

    /** 通用远程抓取：下载到临时目录并返回本地路径 */
    public function fetch(string $url, ?string $key = null): string
    {
        return $this->downloadTo($url, $key, $this->fetchDir());
    }

    /** @param array<string,mixed> $config 合并后的配置 */
    protected function cfg(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    /** 去掉开头斜杠与 .. 段，防目录穿越 */
    protected function normalizeKey(string $key): string
    {
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $key)) as $segment) {
            if ('' === $segment || '.' === $segment || '..' === $segment) {
                continue;
            }
            $parts[] = $segment;
        }

        return implode('/', $parts);
    }

    /** 加 prefix，且对已经带 prefix 的 key 幂等（delete 传回 upload 的 key 不会重复加） */
    protected function objectKey(string $key): string
    {
        $clean  = $this->normalizeKey($key);
        $prefix = trim(str_replace('\\', '/', (string) $this->cfg('prefix')), '/');
        if ('' === $prefix) {
            return $clean;
        }
        if ($clean === $prefix || 0 === strpos($clean, $prefix . '/')) {
            return $clean;
        }

        return $prefix . '/' . $clean;
    }

    /** URL 路径里使用的编码 key（保留 / 分段） */
    protected function encodedKey(string $key): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $this->objectKey($key))));
    }

    /** @return array{key:string,url:string,size:int} */
    protected function result(string $key, int $size): array
    {
        return [
            'key'  => $this->objectKey($key),
            'url'  => $this->url($key),
            'size' => $size,
        ];
    }

    /** 统一失败出口：记录错误并抛业务异常 */
    protected function fail(string $message): never
    {
        $this->error = $message;

        throw new BusinessException($message);
    }

    /** 统一网络调用入口 */
    protected function call(string $method, string $url, array $headers = [], string $body = ''): HttpResponse
    {
        $response = HttpClient::request($method, $url, $headers, $body, (int) $this->cfg('timeout', 30));
        if ($response->isNetworkError()) {
            $this->fail('网络请求失败：' . ($response->error ?: '未知错误'));
        }

        return $response;
    }

    /** 校验 2xx，失败给出可排查的错误信息 */
    protected function assertOk(HttpResponse $response, string $action): void
    {
        if (!$response->isOk()) {
            $this->fail($action . '失败（HTTP ' . $response->status . '）：' . substr($response->text(), 0, 300));
        }
        $this->error = '';
    }

    /** 下载远程资源到指定目录，校验大小与扩展名，返回本地绝对路径 */
    protected function downloadTo(string $url, ?string $key, string $dir): string
    {
        if (!preg_match('#^https?://#i', $url)) {
            $this->fail('远程地址不合法：' . $url);
        }

        $response = $this->call('GET', $url);
        $this->assertOk($response, '下载远程文件');
        $body = $response->body;
        $size = strlen($body);

        $maxSize = (int) $this->cfg('max_size', 52428800);
        if ($maxSize > 0 && $size > $maxSize) {
            $this->fail("远程文件超过大小限制（{$size} > {$maxSize} 字节）");
        }

        $name = $key ?: (string) (parse_url($url, PHP_URL_PATH) ?: 'download');
        $name = basename(str_replace('\\', '/', $name));
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowed = (array) $this->cfg('allow_ext', []);
        if (empty($allowed)) {
            $allowed = self::ALLOW_EXT;
        }
        if ('' !== $ext && !in_array($ext, $allowed, true)) {
            $this->fail('不允许的远程文件类型：' . $ext);
        }

        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            $this->fail('创建抓取目录失败：' . $dir);
        }

        $safeName = '' === $ext ? $name . '.bin' : $name;
        $target   = rtrim($dir, '/') . '/' . Signer::nonce(12) . '_' . $safeName;
        if (false === @file_put_contents($target, $body)) {
            $this->fail('写入抓取文件失败：' . $target);
        }

        return $target;
    }

    /** 抓取落盘目录，默认系统临时目录（Local 覆盖为 public/uploads） */
    protected function fetchDir(): string
    {
        $dir = (string) $this->cfg('fetch_dir');
        if ('' !== $dir) {
            return $dir;
        }

        return rtrim(sys_get_temp_dir(), '/') . '/movesay_storage_fetch';
    }

    /** Local 落盘根目录，默认 public/ */
    protected function localRoot(): string
    {
        $root = (string) $this->cfg('root');
        if ('' !== $root) {
            return rtrim($root, '/');
        }

        return function_exists('public_path')
            ? rtrim(public_path(), '/')
            : rtrim(sys_get_temp_dir(), '/');
    }

    /** 读取待上传的本地文件内容 */
    protected function readLocal(string $localPath): string
    {
        if ('' === $localPath || !is_file($localPath)) {
            $this->fail('本地文件不存在或不可读：' . $localPath);
        }
        $content = @file_get_contents($localPath);
        if (false === $content) {
            $this->fail('读取本地文件失败：' . $localPath);
        }

        return $content;
    }

    /** 依据扩展名给出 Content-Type */
    protected function contentType(string $key): string
    {
        $ext  = strtolower(pathinfo($key, PATHINFO_EXTENSION));
        $mime = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'gif' => 'image/gif',  'webp' => 'image/webp', 'svg' => 'image/svg+xml',
            'mp4' => 'video/mp4',  'mp3'  => 'audio/mpeg', 'pdf' => 'application/pdf',
            'json' => 'application/json', 'txt' => 'text/plain',
        ];

        return $mime[$ext] ?? 'application/octet-stream';
    }
}
