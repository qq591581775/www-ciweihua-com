<?php

declare(strict_types=1);

namespace app\common\middleware;

use think\Response;

/**
 * 跨域中间件.
 *
 * 全局公共中间件，挂在根 app/middleware.php（global）里，对所有请求统一处理跨域头。
 * 浏览器对复杂请求（自定义头、非简单方法）会先发 OPTIONS 预检，
 * 这里直接返回 204 空响应并带上跨域头，避免预检落到控制器 405。
 *
 * 注意：Access-Control-Allow-Credentials 为 true 时，Origin 不能是通配符 *，
 * 浏览器规范会拒绝；所以允许携带凭证时按请求的 Origin 回显，未带凭证则用 *。
 */
class CorsMiddleware
{
    /**
     * 允许的请求头（按请求 Origin 实际携带的合并白名单）.
     */
    private const ALLOWED_HEADERS = [
        'Authorization', 'Content-Type', 'X-Token', 'X-Requested-With', 'Access-Token',
        'If-Match', 'If-None-Match', 'If-Unmodified-Since', 'If-Modified-Since',
        'Cache-Control', 'Accept', 'Accept-Encoding', 'Accept-Language', 'Origin',
        'Referer', 'User-Agent', 'token', 'version', 'Form-type',
    ];

    /**
     * 允许的请求方法.
     */
    private const ALLOWED_METHODS = 'GET, POST, PATCH, PUT, DELETE, OPTIONS';

    /**
     * 预检缓存时长（秒，20 天）.
     */
    private const MAX_AGE = 1728000;

    /**
     * 处理跨域请求.
     *
     * @param mixed $request 请求对象
     *
     * @return Response
     */
    public function handle($request, \Closure $next): Response
    {
        $headers = $this->buildHeaders((string) $request->header('origin', ''));

        // OPTIONS 预检：直接返回 204 空响应，不让请求落到控制器
        if ('OPTIONS' === strtoupper($request->method())) {
            return Response::create('', 'html', 204)->header($headers);
        }

        $response = $next($request);

        return $response->header($headers);
    }

    /**
     * 组装跨域响应头.
     *
     * @param string $origin 请求 Origin 头
     */
    private function buildHeaders(string $origin): array
    {
        // 带 Origin 且非通配场景才回显（支持凭证），否则用 *
        $allowOrigin = $origin !== '' ? $origin : '*';

        return [
            'Access-Control-Allow-Origin'      => $allowOrigin,
            'Access-Control-Allow-Headers'     => implode(', ', self::ALLOWED_HEADERS),
            'Access-Control-Allow-Methods'     => self::ALLOWED_METHODS,
            'Access-Control-Max-Age'           => (string) self::MAX_AGE,
            'Access-Control-Allow-Credentials' => 'true',
        ];
    }
}
