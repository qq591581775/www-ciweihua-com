<?php

declare(strict_types=1);

namespace app\common\service\support;

use app\common\exception\BusinessException;

/**
 * 多平台驱动注册中心.
 *
 * 统一「驱动名 → 实现类」的映射，云存储 / 短信 / 邮箱 / 支付 / 机器人共用。
 * 内置驱动由各 Manager 在 boot() 时注册，插件可通过 register() 追加自己的驱动，
 * 后台切换平台只改 sys_config 里的 default，不需要改代码。
 *
 * 之所以用中心化注册表而不是各写一套 match：
 *   - 配置表可以列出当前可用的全部平台（options 接口）；
 *   - 测试可以断言驱动解析结果而不触发真实网络请求；
 *   - 插件扩展有唯一入口。
 */
final class DriverRegistry
{
    /** @var array<string, array<string, string>> domain => [driverName => className] */
    private static array $map = [];

    /** @var array<string, array<string, string>> domain => [driverName => 展示名] */
    private static array $labels = [];

    public static function register(string $domain, string $name, string $class, string $label = ''): void
    {
        if (!class_exists($class)) {
            throw new BusinessException("驱动类不存在：{$class}");
        }
        self::$map[$domain][$name]    = $class;
        self::$labels[$domain][$name] = '' !== $label ? $label : $name;
    }

    /** 批量注册，已存在则覆盖 */
    public static function registerMany(string $domain, array $drivers): void
    {
        foreach ($drivers as $name => $item) {
            if (is_array($item)) {
                self::register($domain, (string) $name, (string) $item[0], (string) ($item[1] ?? ''));
            } else {
                self::register($domain, (string) $name, (string) $item);
            }
        }
    }

    public static function has(string $domain, string $name): bool
    {
        return isset(self::$map[$domain][$name]);
    }

    /** @return array<string,string> name => className */
    public static function drivers(string $domain): array
    {
        return self::$map[$domain] ?? [];
    }

    /** @return array<string,string> name => 展示名 */
    public static function options(string $domain): array
    {
        $options = [];
        foreach (array_keys(self::$map[$domain] ?? []) as $name) {
            $options[$name] = self::$labels[$domain][$name] ?? $name;
        }

        return $options;
    }

    public static function className(string $domain, string $name): string
    {
        return self::$map[$domain][$name] ?? '';
    }

    /**
     * 实例化驱动.
     *
     * @param array<string,mixed> $config 传给驱动构造器的配置数组
     * @throws BusinessException 未注册的驱动
     */
    public static function make(string $domain, string $name, array $config = []): object
    {
        $class = self::className($domain, $name);
        if ('' === $class) {
            throw new BusinessException("未知的{$domain}驱动：{$name}");
        }

        $constructor = (new \ReflectionClass($class))->getConstructor();
        if (null === $constructor || 0 === $constructor->getNumberOfParameters()) {
            return new $class();
        }

        return new $class($config);
    }

    /** 仅供测试：清空注册表 */
    public static function reset(): void
    {
        self::$map    = [];
        self::$labels = [];
    }
}
