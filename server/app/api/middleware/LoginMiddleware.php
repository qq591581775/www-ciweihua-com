<?php

declare(strict_types=1);

namespace app\api\middleware;

use app\BaseController;
use app\common\cache\user\UserTokenCache;
use app\common\enum\CodeEnum;
use app\common\enum\StatusEnum;
use app\common\exception\BusinessException;
use app\common\service\token\UserTokenService;
use think\facade\Db;
use think\response\Json;

/**
 * 用户登录中间件
 *
 * api 应用专属中间件，挂在 app/api/config/route.php 的 middleware 键里，
 * 对 api 所有路由生效。免登录动作由控制器 $noNeedLogin 属性声明（写动作名，'*' 通配），
 * BaseController::isExempt() 命中即放行，不再依赖路由分组。
 */
class LoginMiddleware
{
    /**
     * 登录验证
     *
     * @param mixed $request
     *
     * @return Json|mixed
     */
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

        $userInfo = (new UserTokenCache())->getUserInfo($token);
        if (empty($userInfo)) {
            throw new BusinessException('登录超时，请重新登录', CodeEnum::LOGIN_FAILURE->value);
        }

        // 令牌缓存在本应用目录里（runtime/api），后台（runtime/adminapi）作废令牌时清不到这一份，
        // 所以状态要每次请求回库确认，停用/删除才立即生效——与商户端 AuthMiddleware 同口径
        $this->assertUsable((int) ($userInfo['user_id'] ?? 0));

        // token临近过期，自动续期
        $beExpireDuration = config('user_token.be_expire_duration');
        if (time() > ((strtotime((string) $userInfo['expire_time']) ?: 0) - $beExpireDuration)) {
            $result = UserTokenService::overtimeToken($token);
            // 续期失败（数据表被删除导致）
            if (empty($result)) {
                throw new BusinessException('登录过期', CodeEnum::LOGIN_FAILURE->value);
            }
        }

        // 给request赋值，用于控制器
        $request->userInfo = $userInfo;
        $request->userId   = $userInfo['user_id'] ?? 0;

        return $next($request);
    }

    /**
     * 账号是否仍然可用
     *
     * @param int $userId
     * @return void
     *
     * @throws BusinessException
     */
    private function assertUsable(int $userId): void
    {
        $row = Db::name('user')->where('id', $userId)->field(['status'])->find();

        if (empty($row)) {
            throw new BusinessException('账号不存在，请重新登录', CodeEnum::LOGIN_FAILURE->value);
        }
        if (StatusEnum::DISABLED->value === (int) $row['status']) {
            throw new BusinessException('账号已停用', CodeEnum::LOGIN_FAILURE->value);
        }
    }
}
