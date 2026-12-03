<?php

// 用户端接口认证链（应用级配置）。
// 登录校验由 app/api/middleware/LoginMiddleware 承载，免登录动作在各控制器
// 以 $noNeedLogin 声明（与 adminapi 同口径），InitMiddleware 解析控制器后由
// BaseController::isExempt() 判断是否放行。
//
// 与 adminapi 同样全部为「路由级」中间件，不能提升到全局 app/middleware.php：
// 全局组在路由分发**之前**执行，那时 request->layer()/controller()/action() 全为空字符串，
// 限流与请求锁的键会退化，isExempt() 也读不到控制器的 $noNeedLogin。
return [
    'middleware' => [
        // 控制器存在性校验：解析不出 BaseController 子类当场 404，防止未注册路径绕过后续链
        \app\common\middleware\InitMiddleware::class,
        // 接口限流：写接口按「IP + 路由 + 身份」滑动窗口计数，超限返回 429
        \app\common\middleware\RateLimitMiddleware::class,
        // 请求锁：写接口按「IP + 路由 + 请求体摘要」加 8 秒 TTL 锁，拦前端连点与并发重复提交
        \app\common\middleware\RequestLockMiddleware::class,
        // 登录校验：按 token 查用户缓存并写 request 身份；免登录动作由 $noNeedLogin 豁免
        \app\api\middleware\LoginMiddleware::class,
    ],
];
