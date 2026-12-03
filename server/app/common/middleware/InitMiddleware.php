<?php

declare(strict_types=1);

namespace app\common\middleware;

use app\BaseController;
use think\exception\HttpException;

/**
 * 初始化校验中间件（adminapi / api 共用）
 *
 * 只确认请求指向的控制器类真的存在，不存在就当场 404，
 * 不要等调度到 exec() 才炸。
 *
 * 挂在应用级 config/route.php 声明的认证链 middleware 键里，对所有匹配路由生效（含插件路由）。
 * 用 BaseController::controllerClass() 统一解析——插件路由（request()->addon
 * 非空）拼 addons\<插件>\controller 类名，核心路由拼 app\<应用>\controller 类名，
 * 两类都不会被误判 404。
 */
class InitMiddleware
{
    /**
     * 初始化.
     *
     * @param mixed $request
     *
     * @return mixed
     *
     * @throws HttpException
     */
    public function handle($request, \Closure $next)
    {
        $class = BaseController::controllerClass($request);

        if ($class === null || !is_subclass_of($class, BaseController::class)) {
            // 取不到类名或非 BaseController 子类：视为不存在（避免误放行）
            throw new HttpException(404, 'controller not exists');
        }

        return $next($request);
    }
}
