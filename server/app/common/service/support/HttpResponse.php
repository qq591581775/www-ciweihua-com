<?php

declare(strict_types=1);

namespace app\common\service\support;

/**
 * HTTP 响应值对象.
 *
 * 所有核心基础能力（云存储 / 短信 / 支付 / 邮箱 / 机器人）统一用这个结构，
 * 避免各驱动自行解析 curl 结果、也方便在单元测试里直接构造响应。
 */
final class HttpResponse
{
    /** 网络层错误（curl 未发出请求）时用 status=0 表示 */
    public const NETWORK_ERROR = 0;

    public function __construct(
        public readonly int $status,
        public readonly string $body = '',
        public readonly array $headers = [],
        public readonly string $error = ''
    ) {
    }

    /**
     * 用数组快速构造（单测 / fake handler 用）.
     *
     * @param array{status?: int, body?: string|array, headers?: array, error?: string} $data
     */
    public static function fromArray(array $data): self
    {
        $body = $data['body'] ?? '';
        if (is_array($body)) {
            $body = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return new self(
            (int) ($data['status'] ?? 200),
            (string) $body,
            (array) ($data['headers'] ?? []),
            (string) ($data['error'] ?? '')
        );
    }

    public function isOk(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function isNetworkError(): bool
    {
        return self::NETWORK_ERROR === $this->status;
    }

    /** 响应头大小写不敏感查找 */
    public function header(string $name): string
    {
        foreach ($this->headers as $key => $value) {
            if (0 === strcasecmp((string) $key, $name)) {
                return (string) $value;
            }
        }

        return '';
    }

    /** @return array<string,mixed> */
    public function json(): array
    {
        $data = json_decode($this->body, true);

        return is_array($data) ? $data : [];
    }

    public function text(): string
    {
        return $this->body;
    }
}
