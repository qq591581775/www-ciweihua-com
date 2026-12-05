<?php

declare(strict_types=1);

namespace app\adminapi\middleware;

use app\BaseController;
use app\common\cache\admin\AdminAuthCache;
use app\common\enum\CodeEnum;
use app\common\exception\BusinessException;
use app\common\model\admin\AdminMenu;
use think\helper\Str;

/**
 * 平台端权限验证中间件
 *
 * 权限单位是「页面菜单（type=C）」，不是单个按钮：
 * - 页面菜单 is_show=0 表示该页面已隐藏，接口同时拒绝，不能靠前端隐藏侧边栏来兜底；
 * - 管理员只要被授予该控制器下任一页面菜单，页面内 options / detail / all 等页面必需动作一并放行；
 * - 没有对应页面菜单的跨控制器动作（如 cms.seo/rebuild），仍按 admin_menu 中登记的 A 行精确校验；
 * - 未在 admin_menu 登记、也未声明 noNeedAuth 的接口默认拒绝，避免漏登记即放行。
 *
 * type=A 的 is_show 只是权限树里的展示开关，不参与接口拒绝判断，否则隐藏按钮会把
 * 详情、删除等动作全部误杀。
 */
class AuthMiddleware
{
    /**
     * 权限验证
     *
     * @param mixed    $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle($request, \Closure $next)
    {
        // 免鉴权动作：控制器 $noNeedAuth 命中即放行
        if (BaseController::isExempt($request, 'noNeedAuth')) {
            return $next($request);
        }

        // 免登录动作放行后没有登录态（LoginMiddleware 已豁免），
        // 无 adminInfo 可校验，直接放行（登录态校验由 LoginMiddleware 负责）。
        if (empty($request->adminInfo)) {
            return $next($request);
        }

        $adminId = (int) ($request->adminInfo['admin_id'] ?? 0);
        if (is_super_admin($adminId)) {
            return $next($request);
        }

        $controller = strtolower(BaseController::controllerName($request));
        $actionUri  = $controller . '/' . strtolower((string) $request->action());

        // 当前控制器对应的页面菜单（type=C）。权限标识取 perms（接口地址），
        // url 已改为页面路径，不参与鉴权。一个控制器可能挂多个页面（如协议 / 单页共用
        // cms.category），只要还有可见页面，就不能因为另一个页面隐藏而整组拒绝。
        $pageMenus = AdminMenu::where('type', 'C')
            ->whereLike('perms', $controller . '/%')
            ->field('perms,is_show')
            ->select()
            ->toArray();

        $adminAuthCache = new AdminAuthCache($adminId);
        $adminUris      = $this->formatUrl($adminAuthCache->getAdminUri() ?? []);

        if (!empty($pageMenus)) {
            $visibleMenus = array_filter($pageMenus, static fn (array $menu): bool => 1 === (int) $menu['is_show']);
            if (empty($visibleMenus)) {
                throw new BusinessException('该页面已隐藏，接口访问已关闭', CodeEnum::ERROR->value);
            }

            foreach ($adminUris as $uri) {
                if (str_starts_with($uri, $controller . '/')) {
                    return $next($request);
                }
            }

            throw new BusinessException('权限不足，无法访问或操作', CodeEnum::ERROR->value);
        }

        // 没有页面菜单的独立动作：必须精确登记在 admin_menu，且当前管理员被授予。
        $allUris = $this->formatUrl($adminAuthCache->getAllUri() ?? []);
        if (!in_array($actionUri, $allUris, true)) {
            throw new BusinessException('接口未登记权限，访问已拒绝', CodeEnum::ERROR->value);
        }
        if (in_array($actionUri, $adminUris, true)) {
            return $next($request);
        }

        throw new BusinessException('权限不足，无法访问或操作', CodeEnum::ERROR->value);
    }

    /**
     * 格式化URL
     *
     * @param array $data
     * @return array
     */
    public function formatUrl(array $data): array
    {
        return array_map(fn ($item) => strtolower(Str::camel((string) $item)), $data);
    }
}
