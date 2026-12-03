<?php

// 后台接口认证链（应用级配置）：Route 构造自动读 config('route.middleware') 挂到路由队列（dispatch 后执行）。
// 接口路由规则不再写 route/app.php：未匹配 URL 由框架默认调度（checkUrlDispatch）解析 <控制器>/<动作>，
// 应用专属中间件（Login/Auth/AdminLog）在 app/adminapi/middleware/，共用底座在 app/common/middleware/。
//
// 全部为「路由级」中间件，不能提升到全局 app/middleware.php：全局组在路由分发**之前**执行，
// 那时 request->layer()/controller()/action() 全为空字符串，这几个中间件的键与豁免判断都会失效。
return [
    'middleware' => [
        // 控制器存在性校验：解析不出 BaseController 子类当场 404，防止未注册路径绕过后续链
        \app\common\middleware\InitMiddleware::class,
        // 接口限流：写接口按「IP + 路由 + 身份」滑动窗口计数，超限返回 429
        \app\common\middleware\RateLimitMiddleware::class,
        // 请求锁：写接口按「IP + 路由 + 请求体摘要」加 8 秒 TTL 锁，拦前端连点与并发重复提交
        \app\common\middleware\RequestLockMiddleware::class,
        // 登录校验：全 B 端只查 AdminTokenCache 一份，按 token 里的终端值反查终端并注入租户上下文
        \app\adminapi\middleware\LoginMiddleware::class,
        // 权限校验：拿 controller()/action() 拼权限标识，与 admin_menu.url 比对
        \app\adminapi\middleware\AuthMiddleware::class,
        // 操作日志：仅写请求成功后记录；Log / Index 控制器跳过（前者防「看日志」也写日志，后者登录日志由登录逻辑内联记录）
        \app\adminapi\middleware\AdminLogMiddleware::class,
    ],
];
