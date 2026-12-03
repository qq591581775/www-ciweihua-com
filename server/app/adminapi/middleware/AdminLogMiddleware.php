<?php

declare(strict_types=1);

namespace app\adminapi\middleware;

use app\common\logic\admin\AdminLogLogic;
use think\Request;
use think\Response;

/**
 * 管理员操作日志中间件
 *
 * adminapi 应用专属中间件，挂在认证链末尾（Init→RateLimit→RequestLock→Login→Auth→AdminLog），
 * 记录后台常规写操作日志。登录 / 登出日志由 AdminLogic 内联记录——
 * 它们在认证链的特殊位置（登录免登录、无 adminInfo），且 TP8 Pipeline 每个
 * 中间件层都捕获下一层异常并转 Response（不向上传播），本中间件在 Auth 之后
 * 的 catch 永远接不到控制器抛出的业务异常，只能记录成功路径，故不承担登录日志。
 *
 *   - 只记上行请求（POST / PUT / PATCH / DELETE），GET 列表 / 详情不落库，避免刷屏；
 *   - 需要登录态（adminInfo 非空），权限被 Auth 拦掉的请求到不了这里；
 *   - 日志模块自身（LogController）跳过，防止「看日志」也写日志；
 *   - 登录 / 登出（LoginController）跳过——它们由 AdminLogic 内联记录，
 *     这里再按常规写操作记一条会重复。
 *
 * 记录动作放在 $next 之后，只拿成功响应的内容；写日志失败绝不能影响业务请求。
 */
class AdminLogMiddleware
{
    /**
     * 跳过记录的控制器名（request()->controller() 末段，不含层前缀）
     *
     * Log：防止「看日志」也写日志；
     * Index：统一登录 / 登出入口的登录日志由登录逻辑内联记录，这里再记会重复。
     */
    private const SKIP_CONTROLLERS = ['Log', 'Index'];

    /**
     * 处理请求
     *
     * @param Request $request
     * @param \Closure $next
     * @return Response
     */
    public function handle($request, \Closure $next)
    {
        $response = $next($request);

        $this->record($request, $response);

        return $response;
    }

    /**
     * 落库一条常规操作日志（失败静默）
     *
     * 只处理上行请求（非 GET），登录 / 登出由 AdminLogic 内联记录——
     * 它们在认证链的特殊位置：登录动作免登录、无 adminInfo，且 TP8 Pipeline 的
     * 每个中间件层都会捕获下一层异常并转 Response（不向上传播），本中间件在
     * Auth 之后，catch 永远接不到控制器抛出的业务异常，只能记录成功路径。
     *
     * @param Request $request
     * @param Response $response
     * @return void
     */
    private function record($request, Response $response): void
    {
        try {
            if ($request->isGet()) {
                return;
            }

            $controller = $this->controllerName($request);
            if (in_array($controller, self::SKIP_CONTROLLERS, true)) {
                return;
            }

            $adminInfo = (array) ($request->adminInfo ?? []);
            // 常规写操作需要登录态
            if (empty($adminInfo)) {
                return;
            }

            $action = (string) $request->action();
            $class  = \app\BaseController::controllerClass($request) ?? '';

            AdminLogLogic::record([
                'admin_id'   => (int) ($adminInfo['admin_id'] ?? 0),
                'terminal'   => AdminLogLogic::terminalFromAdminInfo($adminInfo),
                'action'     => $this->actionTitle($class, $action),
                'url'        => AdminLogLogic::requestUri(),
                'params'     => AdminLogLogic::clip(
                    AdminLogLogic::safeJson(AdminLogLogic::maskParams((array) $request->post()))
                ),
                'result'     => AdminLogLogic::clip((string) $response->getContent()),
                'ip'         => mb_substr((string) $request->ip(), 0, 45),
            ]);
        } catch (\Throwable $e) {
            // 写日志失败不影响业务，静默吞掉
        }
    }

    /**
     * 取控制器名（末段，去掉层前缀，如 adminapi.Log → Log）
     *
     * @param Request $request
     * @return string
     */
    private function controllerName(Request $request): string
    {
        $controller = (string) $request->controller();
        $pos = strrpos($controller, '.');
        if (false !== $pos) {
            return substr($controller, $pos + 1);
        }

        return $controller;
    }

    /**
     * 从控制器方法 DocBlock 首行取操作名称，取不到回落动作名
     *
     * @param string $class
     * @param string $action
     * @return string
     */
    private function actionTitle(string $class, string $action): string
    {
        try {
            if (class_exists($class)) {
                $doc = (new \ReflectionMethod($class, $action))->getDocComment();
                if (is_string($doc)) {
                    foreach (explode("\n", $doc) as $line) {
                        $line = trim($line, " \t\n\r\0\x0B*/");
                        if ('' !== $line && !str_starts_with($line, '@')) {
                            return mb_substr($line, 0, 64);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // 反射失败回落动作名
        }

        return mb_substr($action, 0, 64);
    }
}
