<?php

declare(strict_types=1);

namespace app\common\service\support;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * 统一 HTTP 客户端（生产走 Guzzle，测试可注入假响应）.
 *
 * 核心基础能力的所有外部调用都走这里，好处有三：
 *   1. 驱动只关心「签名 + 报文」，不重复实现 HTTP；
 *   2. 单测可用 setHandler() 注入假响应，完整验证签名与报文而不联网；
 *   3. 超时、错误、响应头解析只在一处维护。
 *
 * 生产环境走 Guzzle；测试环境注入 handler：
 *   HttpClient::setHandler(fn($method,$url,$headers,$body,$timeout) => HttpResponse::fromArray([...]));
 *   HttpClient::setHandler(null); // 恢复
 */
final class HttpClient
{
    public const DEFAULT_TIMEOUT = 10;

    /** @var Client|null Guzzle 客户端（懒加载） */
    private static ?Client $client = null;

    /** @var callable|null fn(string $method, string $url, array $headers, string $body, int $timeout): HttpResponse */
    private static $handler = null;

    /** @var array<int, array{method:string,url:string,headers:array,body:string,timeout:int}> 最近一次 fake 记录，便于断言 */
    private static array $records = [];

    /**
     * 注入/清除请求处理器.
     *
     * @param callable|null $handler 返回 HttpResponse 或 HttpResponse::fromArray() 可接受的数组
     */
    public static function setHandler(?callable $handler): void
    {
        self::$handler = $handler;
        self::$records = [];
    }

    public static function hasHandler(): bool
    {
        return null !== self::$handler;
    }

    /** @return array<int, array{method:string,url:string,headers:array,body:string,timeout:int}> */
    public static function records(): array
    {
        return self::$records;
    }

    /** 最近一次请求 */
    public static function last(): array
    {
        return self::$records[count(self::$records) - 1] ?? [
            'method' => '', 'url' => '', 'headers' => [], 'body' => '', 'timeout' => 0,
        ];
    }

    /**
     * 发起请求.
     *
     * @param array<string,string>|array<int,string> $headers 关联数组或 "Name: value" 列表
     */
    public static function request(
        string $method,
        string $url,
        array $headers = [],
        string $body = '',
        int $timeout = self::DEFAULT_TIMEOUT
    ): HttpResponse {
        $normalized = self::normalizeHeaders($headers);
        $method     = strtoupper($method);
        $timeout    = max(1, $timeout);

        if (null !== self::$handler) {
            self::$records[] = [
                'method'  => $method,
                'url'     => $url,
                'headers' => $normalized,
                'body'    => $body,
                'timeout' => $timeout,
            ];
            $result = (self::$handler)($method, $url, $normalized, $body, $timeout);

            return $result instanceof HttpResponse ? $result : HttpResponse::fromArray((array) $result);
        }

        return self::guzzle($method, $url, $normalized, $body, $timeout);
    }

    public static function get(string $url, array $headers = [], int $timeout = self::DEFAULT_TIMEOUT): HttpResponse
    {
        return self::request('GET', $url, $headers, '', $timeout);
    }

    public static function post(string $url, string $body, array $headers = [], int $timeout = self::DEFAULT_TIMEOUT): HttpResponse
    {
        return self::request('POST', $url, $headers, $body, $timeout);
    }

    /** @param array<string,mixed> $data */
    public static function postJson(string $url, array $data, array $headers = [], int $timeout = self::DEFAULT_TIMEOUT): HttpResponse
    {
        $headers = self::withHeader($headers, 'Content-Type', 'application/json; charset=utf-8');

        return self::post($url, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $headers, $timeout);
    }

    /** @param array<string,mixed>|string $data */
    public static function postForm(string $url, $data, array $headers = [], int $timeout = self::DEFAULT_TIMEOUT): HttpResponse
    {
        $headers = self::withHeader($headers, 'Content-Type', 'application/x-www-form-urlencoded');
        $body    = is_array($data) ? http_build_query($data, '', '&', PHP_QUERY_RFC3986) : (string) $data;

        return self::post($url, $body, $headers, $timeout);
    }

    public static function put(string $url, string $body, array $headers = [], int $timeout = self::DEFAULT_TIMEOUT): HttpResponse
    {
        return self::request('PUT', $url, $headers, $body, $timeout);
    }

    public static function delete(string $url, array $headers = [], string $body = '', int $timeout = self::DEFAULT_TIMEOUT): HttpResponse
    {
        return self::request('DELETE', $url, $headers, $body, $timeout);
    }

    /** 追加/覆盖一个请求头（保留调用方原有的键形式） */
    public static function withHeader(array $headers, string $name, string $value): array
    {
        foreach ($headers as $key => $item) {
            if (is_string($key) && 0 === strcasecmp($key, $name)) {
                $headers[$key] = $value;

                return $headers;
            }
            if (is_int($key) && 0 === stripos((string) $item, $name . ':')) {
                $headers[$key] = $name . ': ' . $value;

                return $headers;
            }
        }
        $headers[$name] = $value;

        return $headers;
    }

    /** @return array<string,string> */
    public static function normalizeHeaders(array $headers): array
    {
        $result = [];
        foreach ($headers as $key => $value) {
            if (is_int($key)) {
                $line = (string) $value;
                if (false === ($pos = strpos($line, ':'))) {
                    continue;
                }
                $result[trim(substr($line, 0, $pos))] = trim(substr($line, $pos + 1));
            } else {
                $result[$key] = (string) $value;
            }
        }

        return $result;
    }

    /**
     * 发起 Guzzle 请求.
     *
     * @param array<string,string> $headers
     */
    private static function guzzle(string $method, string $url, array $headers, string $body, int $timeout): HttpResponse
    {
        $options = [
            'headers'         => $headers,
            'timeout'         => $timeout,
            'connect_timeout' => min($timeout, 5),
            'http_errors'     => false,
            'allow_redirects' => false,
            'verify'          => true,
        ];
        if ('' !== $body) {
            $options['body'] = $body;
        }

        try {
            $response = self::client()->request($method, $url, $options);
        } catch (GuzzleException $e) {
            return new HttpResponse(self::NETWORK_ERROR, '', [], $e->getMessage());
        }

        $responseHeaders = [];
        foreach ($response->getHeaders() as $name => $values) {
            $responseHeaders[$name] = implode(', ', $values);
        }

        return new HttpResponse(
            $response->getStatusCode(),
            (string) $response->getBody(),
            $responseHeaders
        );
    }

    /**
     * 懒加载 Guzzle 客户端.
     */
    private static function client(): Client
    {
        return self::$client ??= new Client();
    }
}
