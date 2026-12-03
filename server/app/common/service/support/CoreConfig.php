<?php

declare(strict_types=1);

namespace app\common\service\support;

use app\common\logic\sys\SysConfigLogic;

/**
 * 核心能力配置读取.
 *
 * 项目约定：sys_config 全表在启动时由 SysConfigLogic::registerConfig() 注入 config('*')，
 * 所以运行期统一用两参数 config('<group>.<key>', $default) 读取。
 * 这里再包一层是为了：
 *   1. 避免历史上出现过的三参数 config() 误用（框架 helper 只有 2 个参数）；
 *   2. 对仍然以 JSON 字符串存放的值做兼容解码；
 *   3. 让单元测试可以用 Config::set 注入配置而不必连库。
 */
final class CoreConfig
{
    /**
     * 读一个配置项.
     *
     * @param string $group 分组，如 storage / sms / mail / pay / bot / cron
     * @param string $key   配置名，如 default / aliyun
     */
    public static function get(string $group, string $key, mixed $default = null): mixed
    {
        $value = config('' . $group . '.' . $key, $default);

        return self::decode($value);
    }

    /** 读整个分组（合并默认值，便于新增配置项时平滑升级） */
    public static function group(string $group, array $defaults = []): array
    {
        $value = config('' . $group, []);
        if (is_string($value)) {
            $value = self::decode($value);
        }

        return array_merge($defaults, is_array($value) ? $value : []);
    }

    /** 读取某个平台的完整配置（含该域默认值） */
    public static function engine(string $group, string $name, array $defaults = []): array
    {
        $config = self::get($group, $name, []);
        if (is_string($config)) {
            $config = self::decode($config);
        }

        return array_merge($defaults, is_array($config) ? $config : []);
    }

    /** 写入 sys_config 并同步当前进程快照 */
    public static function set(string $group, string $key, mixed $value): mixed
    {
        return SysConfigLogic::set($group, $key, $value);
    }

    /** @param array<string,mixed> $values */
    public static function setMany(string $group, array $values): void
    {
        foreach ($values as $key => $value) {
            self::set($group, (string) $key, $value);
        }
    }

    /** JSON 字符串还原，非 JSON 原样返回 */
    public static function decode(mixed $value): mixed
    {
        if (!is_string($value) || '' === $value) {
            return $value;
        }
        $first = $value[0];
        if ('{' !== $first && '[' !== $first && '"' !== $first) {
            return $value;
        }
        $decoded = json_decode($value, true);

        return JSON_ERROR_NONE === json_last_error() ? $decoded : $value;
    }

    /** 布尔配置（兼容 1/0、"true"/"on" 等） */
    public static function bool(string $group, string $key, bool $default = false): bool
    {
        $value = self::get($group, $key, $default);
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return 1 === (int) $value;
        }
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'on', 'yes'], true);
        }

        return $default;
    }
}
