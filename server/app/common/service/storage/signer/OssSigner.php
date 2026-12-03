<?php

declare(strict_types=1);

namespace app\common\service\storage\signer;

use app\common\service\support\Signer;

/**
 * 阿里云 OSS 签名（纯计算，不发起任何网络请求）.
 *
 * 覆盖两套算法：
 *   - V1 Header 签名：Authorization: OSS <ak>:<base64(hmac-sha1(stringToSign))>，
 *     用于服务端 PUT Object / DELETE Object 等直连 API；
 *   - V4 PostObject 直传凭证：OSS4-HMAC-SHA256 四级派生密钥对 Base64(policy) 签名，
 *     用于前端表单直传（新 Bucket 已禁用 V1 表单签名）。
 *
 * 四级派生复用 Signer::ossV4SigningKey()，避免在这里重复实现密钥链路。
 */
final class OssSigner
{
    private string $accessKey;
    private string $secretKey;

    public function __construct(string $accessKey, string $secretKey)
    {
        $this->accessKey = trim($accessKey);
        $this->secretKey = trim($secretKey);
    }

    /**
     * V1 Header 签名.
     *
     * 待签串固定为：
     *   VERB\nContent-MD5\nContent-Type\nDate\nCanonicalizedOSSHeaders + CanonicalizedResource
     * 其中 CanonicalizedOSSHeaders 只收集 x-oss-* 头，按小写键排序，每行 "key:value\n"。
     *
     * @param array<string,string> $headers   请求头（键大小写不敏感）
     * @param string               $resource  canonicalResource() 的结果
     * @param string               $verb      HTTP 方法
     */
    public function authorization(array $headers, string $resource, string $verb = 'GET'): string
    {
        $canonicalHeaders = '';
        $ossHeaders       = [];
        foreach ($headers as $name => $value) {
            $lower = strtolower((string) $name);
            if (0 === strpos($lower, 'x-oss-')) {
                $ossHeaders[$lower] = trim((string) $value);
            }
        }
        ksort($ossHeaders, SORT_STRING);
        foreach ($ossHeaders as $name => $value) {
            $canonicalHeaders .= $name . ':' . $value . "\n";
        }

        $stringToSign = strtoupper($verb) . "\n"
            . self::header($headers, 'Content-MD5') . "\n"
            . self::header($headers, 'Content-Type') . "\n"
            . self::header($headers, 'Date') . "\n"
            . $canonicalHeaders
            . $resource;

        return 'OSS ' . $this->accessKey . ':'
            . base64_encode(Signer::hmacSha1($stringToSign, $this->secretKey, true));
    }

    /**
     * CanonicalizedResource：/<bucket>/<key> 加按字典序排列的子资源.
     *
     * @param array<string,string|null> $sub 子资源查询参数，值为空时只输出键名
     */
    public function canonicalResource(string $bucket, string $key, array $sub = []): string
    {
        $bucket = trim($bucket, '/');
        $key    = ltrim($key, '/');
        $path   = '' === $bucket ? '/' . $key : '/' . $bucket . '/' . $key;

        if (empty($sub)) {
            return $path;
        }

        ksort($sub, SORT_STRING);
        $parts = [];
        foreach ($sub as $name => $value) {
            $parts[] = null === $value || '' === $value
                ? (string) $name
                : $name . '=' . (string) $value;
        }

        return $path . '?' . implode('&', $parts);
    }

    /**
     * OSS V4 PostObject 直传凭证.
     *
     * @param string                    $key        目标 object key，为空时不追加 key 条件
     * @param array<int,mixed>          $conditions 额外 policy 条件
     * @param int                       $expire     policy 过期时间（unix 秒）
     * @param string                    $date       UTC 日期 Ymd，或完整的 Ymd\THis\Z（后者用作 x-oss-date）
     * @param string                    $region     regionId，如 oss-cn-hangzhou
     * @return array<string,mixed> 前端表单字段（policy / signature / x_oss_* 等）
     */
    public function postPolicy(string $key, array $conditions, int $expire, string $date, string $region): array
    {
        $shortDate = substr($date, 0, 8);
        $ossDate   = strlen($date) > 8 ? $date : $shortDate . 'T000000Z';
        $credential = sprintf('%s/%s/%s/oss/aliyun_v4_request', $this->accessKey, $shortDate, $region);

        $conditions[] = ['eq', '$x-oss-signature-version', 'OSS4-HMAC-SHA256'];
        $conditions[] = ['eq', '$x-oss-credential', $credential];
        $conditions[] = ['eq', '$x-oss-date', $ossDate];
        if ('' !== $key) {
            $conditions[] = ['eq', '$key', $key];
        }

        $policy = (string) json_encode([
            'expiration' => gmdate('Y-m-d\TH:i:s.000\Z', $expire),
            'conditions' => $conditions,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $base64Policy = base64_encode($policy);
        $signingKey   = Signer::ossV4SigningKey($this->secretKey, $shortDate, $region);
        // V4 Post 签名结果是十六进制字符串，不是 base64
        $signature = Signer::hmacSha256($base64Policy, $signingKey);

        return [
            'accessid'           => $this->accessKey,
            'policy'             => $base64Policy,
            'signature'          => $signature,
            'signature_version'  => 'OSS4-HMAC-SHA256',
            'x_oss_credential'   => $credential,
            'x_oss_date'         => $ossDate,
            'region'             => $region,
            'expire'             => $expire,
            'key'                => $key,
        ];
    }

    /** 大小写不敏感取请求头 */
    private static function header(array $headers, string $name): string
    {
        foreach ($headers as $key => $value) {
            if (is_string($key) && 0 === strcasecmp($key, $name)) {
                return trim((string) $value);
            }
        }

        return '';
    }
}
