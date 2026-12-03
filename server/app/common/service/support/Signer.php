<?php

declare(strict_types=1);

namespace app\common\service\support;

use RuntimeException;

/**
 * 签名工具箱（纯 PHP，无 composer 依赖）.
 *
 * 汇总各平台共用的原语：HMAC 派生、RFC3986 编码、规范化查询串、
 * RSA2 签名验签与 PEM 补全。云存储 / 短信 / 支付 / 机器人的签名类都基于此，
 * 这样签名算法可以脱离网络单独做单元测试。
 */
final class Signer
{
    public static function hmacSha1(string $data, string $key, bool $raw = false): string
    {
        return hash_hmac('sha1', $data, $key, $raw);
    }

    public static function hmacSha256(string $data, string $key, bool $raw = false): string
    {
        return hash_hmac('sha256', $data, $key, $raw);
    }

    /** 阿里云 OSS V4 的四层派生密钥 */
    public static function ossV4SigningKey(string $secret, string $date, string $region, string $service = 'oss'): string
    {
        $kDate    = self::hmacSha256($date, 'aliyun_v4' . $secret, true);
        $kRegion  = self::hmacSha256($region, $kDate, true);
        $kService = self::hmacSha256($service, $kRegion, true);

        return self::hmacSha256('aliyun_v4_request', $kService, true);
    }

    /** 腾讯云 TC3-HMAC-SHA256 的三层派生密钥 */
    public static function tc3SigningKey(string $secret, string $date, string $service): string
    {
        $kDate    = self::hmacSha256($date, 'TC3' . $secret, true);
        $kService = self::hmacSha256($service, $kDate, true);

        return self::hmacSha256('tc3_request', $kService, true);
    }

    /** AWS SigV4（同时适用于 S3 兼容的华为 OBS / MinIO）派生密钥 */
    public static function awsV4SigningKey(string $secret, string $date, string $region, string $service): string
    {
        $kDate    = self::hmacSha256($date, 'AWS4' . $secret, true);
        $kRegion  = self::hmacSha256($region, $kDate, true);
        $kService = self::hmacSha256($service, $kRegion, true);

        return self::hmacSha256('aws4_request', $kService, true);
    }

    /**
     * RFC3986 百分号编码，兼容阿里云 RPC（+ → %20、* → %2A、~ 不编码）.
     */
    public static function percentEncode(string $value): string
    {
        $encoded = rawurlencode($value);

        return str_replace(['+', '*', '%7E'], ['%20', '%2A', '~'], $encoded);
    }

    /** 按键排序生成规范化查询串（值已 percentEncode） */
    public static function canonicalQuery(array $params, bool $urlEncode = true): string
    {
        ksort($params);
        $pairs = [];
        foreach ($params as $key => $value) {
            if (is_array($value) || null === $value) {
                continue;
            }
            $key   = (string) $key;
            $value = (string) $value;
            $pairs[] = $urlEncode
                ? self::percentEncode($key) . '=' . self::percentEncode($value)
                : rawurlencode($key) . '=' . rawurlencode($value);
        }

        return implode('&', $pairs);
    }

    /** 生成随机串（签名 nonce / 订单号 / 幂等键） */
    public static function nonce(int $length = 16): string
    {
        return substr(bin2hex(random_bytes(max(8, (int) ceil($length / 2)))), 0, $length);
    }

    /** 把无 PEM 头尾的 base64 密钥补全，便于后台配置里直接粘贴单行密钥 */
    public static function normalizePem(string $key, bool $private = true): string
    {
        $key = trim($key);
        if (false !== strpos($key, '-----BEGIN')) {
            return $key;
        }
        $key  = preg_replace('/\s+/', '', $key) ?? '';
        $body = chunk_split($key, 64, "\n");
        $label = $private ? 'PRIVATE KEY' : 'PUBLIC KEY';
        if ($private && 0 === strpos($key, 'MIIE')) {
            // PKCS#1 / PKCS#8 都可以交给 openssl 自行识别，统一用 PRIVATE KEY 头
            $label = 'PRIVATE KEY';
        }

        return "-----BEGIN {$label}-----\n{$body}-----END {$label}-----\n";
    }

    /** RSA2（SHA256withRSA）签名，返回 base64 */
    public static function rsaSign(string $data, string $privateKey): string
    {
        $key = openssl_pkey_get_private(self::normalizePem($privateKey));
        if (false === $key) {
            throw new RuntimeException('支付私钥格式错误');
        }
        $ok = @openssl_sign($data, $signature, $key, OPENSSL_ALGO_SHA256);
        unset($key);
        if (!$ok) {
            throw new RuntimeException('RSA2 签名失败：' . (openssl_error_string() ?: '未知错误'));
        }

        return base64_encode($signature);
    }

    /** RSA2 验签，$signature 为 base64 */
    public static function rsaVerify(string $data, string $signature, string $publicKey): bool
    {
        $key = openssl_pkey_get_public(self::normalizePem($publicKey, false));
        if (false === $key) {
            return false;
        }
        $raw = base64_decode($signature, true);
        if (false === $raw) {
            return false;
        }
        $result = 1 === @openssl_verify($data, $raw, $key, OPENSSL_ALGO_SHA256);
        unset($key);

        return $result;
    }

    /** 恒定时间比较，防时序攻击 */
    public static function equals(string $a, string $b): bool
    {
        return hash_equals($a, $b);
    }

    /** 毫秒时间戳（钉钉加签用） */
    public static function millis(): int
    {
        return (int) round(microtime(true) * 1000);
    }
}
