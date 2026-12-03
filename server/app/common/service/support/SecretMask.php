<?php

declare(strict_types=1);

namespace app\common\service\support;

/**
 * 密钥掩码工具.
 *
 * 后台配置接口返回密钥时必须打码；用户提交时若仍是掩码则沿用旧值，
 * 避免「打开配置页 → 直接保存」把密钥覆盖成星号。短信 / 邮箱 / 支付 /
 * 云存储 / 机器人的配置接口共用这一份逻辑。
 */
final class SecretMask
{
    public const MASK = '******';

    public static function mask(string $value): string
    {
        return '' === $value ? '' : self::MASK;
    }

    public static function isMasked(string $value): bool
    {
        return self::MASK === $value;
    }

    public static function resolve(string $input, string $old): string
    {
        return self::isMasked($input) ? $old : trim($input);
    }

    /**
     * 递归打码一组配置.
     *
     * @param array<string,mixed> $config
     * @param array<int,string>   $secretKeys 需要打码的键名（支持点号路径）
     * @return array<string,mixed>
     */
    public static function maskConfig(array $config, array $secretKeys): array
    {
        foreach ($secretKeys as $path) {
            $segments = explode('.', $path);
            $target   = &$config;
            foreach (array_slice($segments, 0, -1) as $segment) {
                if (!isset($target[$segment]) || !is_array($target[$segment])) {
                    continue 2;
                }
                $target = &$target[$segment];
            }
            $last = end($segments);
            if (isset($target[$last]) && is_string($target[$last])) {
                $target[$last] = self::mask($target[$last]);
            }
            unset($target);
        }

        return $config;
    }

    /**
     * 递归还原掩码（把用户提交的值与旧配置合并）.
     *
     * @param array<string,mixed> $input
     * @param array<string,mixed> $old
     * @param array<int,string>   $secretKeys
     * @return array<string,mixed>
     */
    public static function resolveConfig(array $input, array $old, array $secretKeys): array
    {
        foreach ($secretKeys as $path) {
            $segments = explode('.', $path);
            $in       = &$input;
            $from     = &$old;
            foreach (array_slice($segments, 0, -1) as $segment) {
                if (!isset($in[$segment]) || !is_array($in[$segment])) {
                    continue 2;
                }
                $in = &$in[$segment];
                if (isset($from[$segment]) && is_array($from[$segment])) {
                    $from = &$from[$segment];
                } else {
                    $from = [];
                }
            }
            $last = end($segments);
            if (array_key_exists($last, $in)) {
                $in[$last] = self::resolve((string) $in[$last], (string) ($from[$last] ?? ''));
            }
            unset($in, $from);
        }

        return $input;
    }
}
