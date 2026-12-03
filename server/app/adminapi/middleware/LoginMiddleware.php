<?php

declare(strict_types=1);

namespace app\adminapi\middleware;

use app\BaseController;
use app\common\cache\admin\AdminTokenCache;
use app\common\enum\CodeEnum;
use app\common\enum\TerminalEnum;
use app\common\exception\BusinessException;
use app\common\logic\admin\AdminLoginLogic;

/**
 * 登录中间件（adminapi 全终端统一鉴权）
 *
 * 全系统只有 admin 一张 B 端账号表，令牌也只认 admin_token：一个账号可以在多个
 * 终端各持一枚令牌（admin_token 的 unique(admin_id, terminal) 正好承载这件事）。
 * 商户 / 门店 / 收银 / 供应商 / 代理商等分支业务终端下线后，B 端只剩平台后台，
 * 令牌里的 terminal 不再需要解析业务主体。
 */
class LoginMiddleware
{
    public function handle($request, \Closure $next)
    {
        // 免登录动作：控制器 $noNeedLogin 命中即放行
        if (BaseController::isExempt($request, 'noNeedLogin')) {
            return $next($request);
        }

        $token = (string) $request->header('token', '');

        // 缺 token 即登录态失效：用 LOGIN_FAILURE(-1) 而非通用错误码，
        // 各终端据此清本地凭证并跳登录页，同时前端弹出提示告知用户去登录
        if ('' === $token) {
            throw new BusinessException('请先登录后再继续操作', CodeEnum::LOGIN_FAILURE->value);
        }

        $adminInfo = (new AdminTokenCache())->getAdminInfo($token);
        if (empty($adminInfo)) {
            throw new BusinessException('登录超时，请重新登录', CodeEnum::LOGIN_FAILURE->value);
        }

        $terminal = TerminalEnum::fromValue($adminInfo['terminal'] ?? null);

        $request->adminInfo = $adminInfo;
        $request->adminId   = (int) ($adminInfo['admin_id'] ?? 0);
        $request->loginType = 'admin';
        $request->terminal  = $terminal?->value ?? 'admin';

        return $next($request);
    }
}
