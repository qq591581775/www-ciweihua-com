<?php

declare(strict_types=1);

namespace app\common\middleware;

use think\Response;

/**
 * 站点开启检测中间件.
 *
 * 全局公共中间件，挂在根 app/middleware.php（global）里，检查 config('site.site_open')。
 * 站点关闭时，所有接口请求统一返回维护提示（503），前端据此展示维护页。
 * 站点开关在后台「网站设置」维护，缺省开启（sys_config 的 site.site_open 兜底）。
 */
class SiteMiddleware
{
    /**
     * 处理站点开启检测.
     *
     * @param mixed $request 请求对象
     *
     * @return Response
     */
    public function handle($request, \Closure $next): Response
    {
        // 未配置视为开启；'0' / false / 0 视为关闭
        $open = config('site.site_open', true);

        if (false === $open || 0 === $open || '0' === $open) {
            return Response::create(json_encode([
                'code' => 1,
                'msg' => '站点维护中，请稍后访问',
                'data' => [],
                'show' => 1,
            ], JSON_UNESCAPED_UNICODE), 'json', 503);
        }

        return $next($request);
    }
}
