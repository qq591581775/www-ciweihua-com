<?php

declare(strict_types=1);

namespace app\common\service\storage;

/**
 * 存储引擎契约.
 *
 * 所有引擎（本地 / 阿里云 OSS / 腾讯云 COS / 七牛云 / S3 兼容）统一实现此接口，
 * 由 StorageManager::driver() 按 sys_config 里的 storage.default 解析出实例。
 * 网络调用一律走 HttpClient，因此可注入假响应做离线单测。
 */
interface StorageEngine
{
    /**
     * 上传本地文件.
     *
     * @param string $localPath 本地文件绝对路径
     * @param string $savePath  相对保存路径 / 对象 key（如 uploads/images/20261114/a.png）
     * @return array{key:string,url:string,size:int}
     */
    public function upload(string $localPath, string $savePath): array;

    /**
     * 抓取远程资源到本地并返回本地路径（供后续 upload 使用）.
     *
     * @param string|null $key 可选的文件名 / key，用于推断扩展名
     */
    public function fetch(string $url, ?string $key = null): string;

    /** 删除对象 / 本地文件 */
    public function delete(string $key): bool;

    /** 生成可访问 URL */
    public function url(string $key): string;

    /** 最近一次错误信息（成功时为空串） */
    public function getError(): string;
}
