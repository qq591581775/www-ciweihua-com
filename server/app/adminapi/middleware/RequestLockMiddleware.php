<?php

declare(strict_types=1);

namespace app\adminapi\middleware;

use think\facade\Cache;
use think\Response;

/**
 * 请求锁中间件（防并发重复提交）.
 *
 * adminapi / api 共用底座，挂在应用级 config/route.php 的 middleware 键里
 * （adminapi 链 Init→RateLimit→RequestLock→Login→Auth→AdminLog，api 链 Init→RateLimit→RequestLock），
 * 作为路由级中间件对写接口（POST/PUT/DELETE/PATCH）按「客户端 IP + 路由 + 请求体摘要」维度加
 * 分布式锁，同一请求在锁存活期内只允许进入一次，防止前端连点或并发重复提交。
 *
 * 依赖 layer/controller/action（buildKey 里取），必须作为路由级中间件在控制器
 * 解析后执行；放 global 组时这些值为空，键会退化。
 *
 * 锁实现：优先走 think\facade\Cache 的 setnx（Redis 驱动透传原生 setnx+expire，
 * 严格原子）；File 驱动无 setnx，退回 set+has 模拟（单进程可用，尽力而为）。
 */
class RequestLockMiddleware
{
    /**
     * 锁存活时间（秒）.
     *
     * 锁不主动释放、靠 TTL 自然过期，所以窗口要够写请求完成，同时不要太长
     * 以免误伤正常用户，8 秒是常用值（参考 api.saas LockService exec 的 8 秒）。
     */
    private const LOCK_TTL = 8;

    /**
     * 锁前缀.
     */
    private const PREFIX = 'request_lock:';

    /**
     * 需要加锁的请求方法.
     */
    private const LOCK_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /**
     * 处理请求锁.
     *
     * @param mixed $request 请求对象
     *
     * @return Response
     */
    public function handle($request, \Closure $next): Response
    {
        // 只对写方法加锁，GET 与 OPTIONS 直接放行
        if (!in_array(strtoupper($request->method()), self::LOCK_METHODS, true)) {
            return $next($request);
        }

        $key = $this->buildKey($request);

        if (!$this->acquire($key)) {
            // 锁存活期内重复请求：直接提示，不重复执行
            return Response::create(json_encode([
                'code' => 1,
                'msg'  => '请求处理中，请勿重复提交',
                'data' => [],
                'show' => 1,
            ], JSON_UNESCAPED_UNICODE), 'json', 200);
        }

        // 锁不主动释放，靠 TTL 自然过期：LOCK_TTL 秒内的重复提交都被拦截，
        // 真正防连点/防并发（参考 api.saas 的 LockService，但改为不释放更贴合防重复）
        return $next($request);
    }

    /**
     * 获取锁.
     *
     * Redis：setnx + expire 原子；File：set 带过期 + has 模拟。
     */
    private function acquire(string $key): bool
    {
        $cache = Cache::store();

        // Redis 驱动：原生 setnx + expire，严格原子
        if (method_exists($cache, 'setnx')) {
            if ($cache->setnx($key, (string) time())) {
                $cache->expire($key, self::LOCK_TTL);

                return true;
            }

            return false;
        }

        // File 驱动：无原子 setnx，用 set 带过期 + has 模拟（单进程可用）
        if ($cache->has($key)) {
            return false;
        }

        return $cache->set($key, (string) time(), self::LOCK_TTL);
    }

    /**
     * 构建锁键：IP + 路由 + 请求体摘要.
     *
     * @param mixed $request
     */
    private function buildKey($request): string
    {
        $ip     = (string) $request->ip();
        $module = (string) $request->layer();
        $ctrl   = (string) $request->controller();
        $act    = (string) $request->action();
        $body   = (string) $request->getContent();

        return self::PREFIX . md5($ip . '|' . $module . '/' . $ctrl . '/' . $act . '|' . $body);
    }
}
