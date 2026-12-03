<?php

// 全局中间件定义文件

return [
    // 跨域：OPTIONS 预检返回 204，业务响应统一加跨域头
    \app\common\middleware\CorsMiddleware::class,
    // 站点开关：site_open=0 时接口统一返回 503 维护提示
    \app\common\middleware\SiteMiddleware::class,
    // 全局请求缓存
    // \think\middleware\CheckRequestCache::class,
    // 多语言加载
    \think\middleware\LoadLangPack::class,
    // Session初始化
    \think\middleware\SessionInit::class,
];
