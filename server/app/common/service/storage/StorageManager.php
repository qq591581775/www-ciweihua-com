<?php

declare(strict_types=1);

namespace app\common\service\storage;

use app\common\exception\BusinessException;
use app\common\service\storage\engine\Aliyun;
use app\common\service\storage\engine\Local;
use app\common\service\storage\engine\Qcloud;
use app\common\service\storage\engine\Qiniu;
use app\common\service\storage\engine\S3;
use app\common\service\support\CoreConfig;
use app\common\service\support\DriverRegistry;
use app\common\service\support\SecretMask;

/**
 * 多平台云存储静态门面.
 *
 * 配置结构：sys_config 里 group=storage 的行为
 *   - name=default：当前引擎名（字符串，默认 local）
 *   - name=<engine>：该引擎的 JSON 对象，通用字段见 CONFIG_DEFAULTS
 *
 * 内建引擎在 boot() 时统一注册到 DriverRegistry('storage')；
 * 后台切换平台只需改 storage.default，代码不需要分支。
 */
final class StorageManager
{
    /** 后台配置对象的通用字段与缺省值 */
    public const CONFIG_DEFAULTS = [
        'bucket'     => '',
        'access_key' => '',
        'secret_key' => '',
        'region'     => '',
        'domain'     => '',
        'endpoint'   => '',
        'prefix'     => '',
    ];

    /** @var array<string,array{0:class-string,1:string}> 引擎名 => [类名, 展示名] */
    private const ENGINES = [
        'local'  => [Local::class, '本地存储'],
        'aliyun' => [Aliyun::class, '阿里云 OSS'],
        'qcloud' => [Qcloud::class, '腾讯云 COS'],
        'qiniu'  => [Qiniu::class, '七牛云 Kodo'],
        's3'     => [S3::class, 'S3 兼容（AWS / 华为 OBS / MinIO / 又拍云）'],
    ];

    /**
     * 注册全部内建引擎（幂等；只补注册缺失项，避免覆盖插件先登记的同名引擎）.
     */
    public static function boot(): void
    {
        $pending = [];
        foreach (self::ENGINES as $name => $item) {
            if (!DriverRegistry::has('storage', $name)) {
                $pending[$name] = $item;
            }
        }
        if (!empty($pending)) {
            DriverRegistry::registerMany('storage', $pending);
        }
    }

    /** 当前默认引擎名 */
    public static function default(): string
    {
        $value = CoreConfig::get('storage', 'default', 'local');

        return is_string($value) && '' !== $value ? $value : 'local';
    }

    /**
     * 取一个引擎实例.
     *
     * @throws BusinessException 未知引擎 / 引擎未实现契约
     */
    public static function driver(?string $name = null): StorageEngine
    {
        self::boot();
        $name ??= self::default();

        $config = CoreConfig::engine('storage', $name, self::CONFIG_DEFAULTS);
        $engine = DriverRegistry::make('storage', $name, $config);
        if (!$engine instanceof StorageEngine) {
            throw new BusinessException("存储引擎 {$name} 未实现 StorageEngine 契约");
        }

        return $engine;
    }

    /** @return array<string,string> 引擎名 => 展示名（供后台下拉） */
    public static function options(): array
    {
        self::boot();

        return DriverRegistry::options('storage');
    }

    /**
     * 后台配置接口用：返回打码后的完整配置（default + 各引擎 JSON 对象）.
     *
     * @return array<string,mixed>
     */
    public static function config(): array
    {
        self::boot();
        $data = ['default' => self::default()];
        foreach (array_keys(self::ENGINES) as $name) {
            $data[$name] = CoreConfig::engine('storage', $name, self::CONFIG_DEFAULTS);
        }

        return SecretMask::maskConfig($data, self::secretKeys());
    }

    /**
     * 保存后台配置（写 sys_config）.
     *
     * 密钥字段若仍是掩码（用户打开配置页直接保存），沿用库里的旧值，
     * 避免把密钥覆盖成星号。
     *
     * @param array<string,mixed> $input default + 各引擎配置对象
     */
    public static function setConfig(array $input): bool
    {
        $values = self::normalizeInput($input);
        if (empty($values)) {
            return false;
        }
        CoreConfig::setMany('storage', $values);

        return true;
    }

    /**
     * 整理后台提交：掩码还原 + 只保留合法键（纯计算，可离线单测）.
     *
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public static function normalizeInput(array $input): array
    {
        $paths = self::secretKeys();
        $old   = [];
        foreach ($paths as $path) {
            $name = explode('.', $path)[0];
            if (!isset($old[$name])) {
                $old[$name] = CoreConfig::engine('storage', $name, self::CONFIG_DEFAULTS);
            }
        }

        $resolved = SecretMask::resolveConfig($input, $old, $paths);
        $result   = [];
        foreach ($resolved as $key => $value) {
            if ('default' === $key) {
                $result[$key] = is_scalar($value) ? (string) $value : '';
                continue;
            }
            if (isset(self::ENGINES[$key]) && is_array($value)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /** @return array<int,string> 需要打码/还原的密钥路径 */
    private static function secretKeys(): array
    {
        $keys = [];
        foreach (array_keys(self::ENGINES) as $name) {
            if ('local' !== $name) {
                $keys[] = $name . '.secret_key';
            }
        }

        return $keys;
    }
}
