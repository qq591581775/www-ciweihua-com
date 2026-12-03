<?php

declare(strict_types=1);

namespace app;

use think\Service;

/**
 * 应用服务类.
 */
class AppService extends Service
{
    public function register()
    {
        // 全局中间件由框架 Http::loadMiddleware() 从根 app/middleware.php 原生加载，
        // 各应用认证链在 app/<应用>/config/route.php 的 middleware 键声明（Route 自动挂路由队列）。
    }

    public function boot()
    {
        \app\common\logic\sys\SysConfigLogic::registerConfig();
    }
}
