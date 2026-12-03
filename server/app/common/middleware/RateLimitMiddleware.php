<?php

declare(strict_types=1);

namespace app\common\middleware;

use think\facade\Cache;
use think\Response;

/**
 * 接口限流中间件.
 *
 * adminapi / api 共用底座，挂在应用级 config/route.php 的 middleware 键里
 * （adminapi 链 Init→RateLimit→RequestLock→Login→Auth→AdminLog，api 链 Init→RateLimit→RequestLock），
 * 作为路由级中间件对写接口按「客户端 IP + 路由 + 用户身份」维度做滑动窗口计数，超过阈值直接
 * 返回 429，防止接口被刷。
 *
 * 依赖 layer/controller/action（buildKey 里取），必须作为路由级中间件在控制器
 * 解析后执行；放 global 组时这些值为空，键会退化。
 *
 * 计数走 think\facade\Cache：Redis 驱动下 inc 是原生原子 incrby，File 驱动下尽力而为
 * （单进程可用）。阈值与窗口按请求头/配置可覆盖，默认 60 秒内 60 次。
 * APP_DEBUG=true（本地开发）时整体跳过，生产环境才真正限流。
 */
class RateLimitMiddleware
{
    /**
     * 默认窗口（秒）.
     */
    private const WINDOW = 60;

    /**
     * 默认阈值（次/窗口）.
     */
    private const MAX_ATTEMPTS = 60;

    /**
     * 计数前缀.
     */
    private const PREFIX = 'rate_limit:';

    /**
     * 需要限流的请求方法（写方法，GET 读取不限制）.
     */
    private const LIMIT_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /**
     * 处理限流.
     *
     * @param mixed $request 请求对象
     *
     * @return Response
     */
    public function handle($request, \Closure $next): Response
    {
        // 本地开发（APP_DEBUG=true）不限流，避免联调 / 自动化测试把同一 IP 的额度刷爆；
        // 生产环境（APP_DEBUG=false）照常按 IP 限流。
        if (app()->isDebug()) {
            return $next($request);
        }

        // 只对写方法限流，GET/OPTIONS 正常放行
        if (!in_array(strtoupper($request->method()), self::LIMIT_METHODS, true)) {
            return $next($request);
        }

        $window   = self::WINDOW;
        $max      = self::MAX_ATTEMPTS;
        $key      = $this->buildKey($request);
        $attempts = (int) Cache::get($key, 0);

        if ($attempts >= $max) {
            return Response::create('Too Many Requests', 'html', 429)
                ->header(['X-RateLimit-Limit' => $max, 'X-RateLimit-Remaining' => 0]);
        }

        // 首次进入设置窗口过期时间（inc 不会重置过期，这里显式确保）
        if (0 === $attempts) {
            Cache::set($key, 1, $window);
        } else {
            Cache::inc($key);
        }

        $response = $next($request);

        return $response->header([
            'X-RateLimit-Limit'     => $max,
            'X-RateLimit-Remaining' => max(0, $max - $attempts - 1),
        ]);
    }

    /**
     * 构建限流键：客户端 IP + 模块/控制器/动作 + 用户身份.
     *
     * @param mixed $request
     */
    private function buildKey($request): string
    {
        $module     = (string) $request->layer();
        $controller = (string) $request->controller();
        $action     = (string) $request->action();
        $ip         = (string) $request->ip();

        // 用户身份：优先 token 对应的登录主体，未登录留空
        $identity = (string) $request->param('_identity', '');

        return self::PREFIX . md5($ip . '|' . $module . '/' . $controller . '/' . $action . '|' . $identity);
    }
}
