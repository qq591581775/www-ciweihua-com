<?php

declare(strict_types=1);

namespace app\common\service\storage;

use app\common\service\support\CoreConfig;
use app\common\service\support\DriverRegistry;
use think\Exception;

/**
 * 存储模块驱动（旧上传入口的适配层）.
 *
 * SysFileLogic / 后台上传接口仍使用 setUploadFile() → getFileName() → upload($save_dir)
 * 这一套旧接口；这里保留它们，并把调用适配到新的 StorageEngine 契约，
 * 于是 storage.default 切到任意云平台后，现有上传入口无需改动即可工作。
 *
 * 内建引擎登记委托 StorageManager::boot() + DriverRegistry；
 * 插件仍可用 register() 追加自己的引擎（旧 Server 风格或新契约均可）。
 */
class Driver
{
    /** @var array<string,string> 插件通过 register() 登记的引擎 */
    private static array $extra = [];

    /** @var array<string,mixed> */
    private array $config;

    /** @var object StorageEngine 或旧 Server 风格引擎 */
    private object $engine;

    /** @var array<string,mixed> */
    private array $fileInfo = [];

    private string $fileName = '';

    private string $error = '';

    private bool $isInternal = false;

    /**
     * 登记一个存储引擎（供插件在 boot 时调用，同名后到者覆盖）.
     *
     * @param class-string $class
     */
    public static function register(string $name, string $class): void
    {
        self::$extra[$name] = $class;
        if (class_exists($class)) {
            DriverRegistry::register('storage', $name, $class);
        }
    }

    /**
     * 当前可用的引擎名清单.
     *
     * @return string[]
     */
    public static function engines(): array
    {
        StorageManager::boot();

        return array_keys(DriverRegistry::drivers('storage'));
    }

    /**
     * 构造方法.
     *
     * @param array<string,mixed> $config  ['default' => ..., 'engine' => [...]]
     * @param null|string         $storage 指定存储方式，不指定则用系统默认
     *
     * @throws Exception
     */
    public function __construct($config, $storage = null)
    {
        StorageManager::boot();
        $this->config = (array) $config;
        $this->engine = $this->getEngineClass($storage);
    }

    /**
     * 设置上传的文件信息.
     *
     * @param string $name
     *
     * @return mixed
     * @throws Exception
     */
    public function setUploadFile($name = 'iFile')
    {
        if ($this->isLegacy()) {
            $this->engine->setUploadFile($name);
            $this->collectLegacyInfo();

            return null;
        }

        $file = request()->file($name);
        if (empty($file)) {
            throw new Exception('未找到上传文件的信息');
        }

        $limit = array_merge(
            (array) config('file.file_image', []),
            (array) config('file.file_video', []),
            (array) config('file.file_file', [])
        );
        $ext = strtolower((string) $file->extension());
        if (!empty($limit) && !in_array($ext, $limit, true)) {
            throw new Exception('不允许上传' . $file->extension() . '后缀文件');
        }

        $this->fileInfo = [
            'ext'      => $file->extension(),
            'size'     => $file->getSize(),
            'mime'     => $file->getMime(),
            'name'     => $file->getOriginalName(),
            'realPath' => $file->getRealPath(),
        ];
        $this->fileName    = $this->buildSaveName();
        $this->isInternal  = false;
        $this->error       = '';

        return null;
    }

    /**
     * 设置上传的文件信息（内部上传 / 抓取场景，直接给本地路径）.
     *
     * @param string $filePath
     *
     * @return mixed
     */
    public function setUploadFileByReal($filePath)
    {
        if ($this->isLegacy()) {
            $this->engine->setUploadFileByReal($filePath);
            $this->collectLegacyInfo();

            return null;
        }

        $this->isInternal = true;
        $this->fileInfo   = [
            'ext'      => pathinfo($filePath, PATHINFO_EXTENSION),
            'name'     => basename($filePath),
            'size'     => is_file($filePath) ? (int) filesize($filePath) : 0,
            'mime'     => 'application/octet-stream',
            'tmp_name' => $filePath,
            'realPath' => $filePath,
            'error'    => 0,
        ];
        $this->fileName = $this->buildSaveName();
        $this->error    = '';

        return null;
    }

    /**
     * 执行文件上传.
     *
     * @param string $save_dir 保存目录（相对 public）
     *
     * @return bool
     */
    public function upload($save_dir)
    {
        if ($this->isLegacy()) {
            return $this->engine->upload($save_dir);
        }

        $localPath = (string) ($this->fileInfo['realPath'] ?? '');
        if ('' === $localPath || !is_file($localPath)) {
            $this->error = '未找到待上传的本地文件';

            return false;
        }

        // 旧接口只给目录，文件名由 setUploadFile() 生成；这里拼成新契约的 savePath
        $savePath = rtrim((string) $save_dir, '/') . '/' . $this->fileName;
        try {
            $result = $this->engine->upload($localPath, $savePath);
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();

            return false;
        }

        return is_array($result) && isset($result['key']);
    }

    /**
     * 抓取网络资源.
     *
     * @return string 本地文件路径
     */
    public function fetch($url, $key = null)
    {
        try {
            return $this->engine->fetch((string) $url, $key);
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();

            return '';
        }
    }

    /**
     * 执行文件删除.
     *
     * @return bool
     */
    public function delete($fileName)
    {
        try {
            return (bool) $this->engine->delete((string) $fileName);
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();

            return false;
        }
    }

    /**
     * 获取错误信息.
     *
     * @return string
     */
    public function getError()
    {
        return '' !== $this->error ? $this->error : (string) $this->engine->getError();
    }

    /**
     * 获取文件名（不含目录）.
     *
     * @return string
     */
    public function getFileName()
    {
        return $this->isLegacy() ? (string) $this->engine->getFileName() : $this->fileName;
    }

    /**
     * 返回文件信息.
     *
     * @return array<string,mixed>
     */
    public function getFileInfo()
    {
        return $this->isLegacy() ? (array) $this->engine->getFileInfo() : $this->fileInfo;
    }

    /**
     * 获取当前的存储引擎（优先用注册表）.
     *
     * @param null|string $storage 指定存储方式，不指定则用系统默认
     *
     * @return object
     * @throws Exception
     */
    private function getEngineClass($storage = null): object
    {
        StorageManager::boot();
        $name = (string) ($storage ?? ($this->config['default'] ?? StorageManager::default()));

        $class = DriverRegistry::className('storage', $name);
        if ('' === $class) {
            $class = self::$extra[$name] ?? '';
        }
        if ('' === $class) {
            throw new Exception('未找到存储引擎类: ' . $name . '（可用：' . implode('、', self::engines()) . '）');
        }

        $engineConfig = $this->config['engine'][$name] ?? [];
        if (is_string($engineConfig)) {
            $engineConfig = CoreConfig::decode($engineConfig);
        }

        return new $class(is_array($engineConfig) ? $engineConfig : []);
    }

    /** 插件登记的旧 Server 风格引擎没有实现新契约 */
    private function isLegacy(): bool
    {
        return !$this->engine instanceof StorageEngine;
    }

    private function collectLegacyInfo(): void
    {
        $this->fileInfo   = (array) $this->engine->getFileInfo();
        $this->fileName   = (string) $this->engine->getFileName();
        $this->isInternal = false;
    }

    /** 生成保存文件名（与原 Server::buildSaveName 一致） */
    private function buildSaveName(): string
    {
        $realPath = (string) ($this->fileInfo['realPath'] ?? '');
        $ext      = pathinfo((string) ($this->fileInfo['name'] ?? ''), PATHINFO_EXTENSION);

        return date('YmdHis') . substr(md5($realPath), 0, 5)
            . str_pad((string) rand(0, 9999), 4, '0', STR_PAD_LEFT) . ".{$ext}";
    }
}
