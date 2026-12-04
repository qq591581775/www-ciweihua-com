<?php

/**
 * 清理后台权限缓存
 *
 * 用途：数据迁移补了菜单或授权之后，Redis 里的 admin_auth_* 仍是旧值，
 * 会导致后台"菜单不显示""接口权限不足"。部署脚本在迁移后调用本脚本清一次。
 *
 * 执行：cd server && php scripts/clear-auth-cache.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);

if (!is_file($root . '/vendor/autoload.php')) {
    fwrite(STDERR, "未找到 vendor/autoload.php，跳过权限缓存清理\n");
    exit(1);
}

require $root . '/vendor/autoload.php';

try {
    $app = new \think\App($root);
    $app->initialize();

    $cache = new \app\common\cache\admin\AdminAuthCache();
    $ok    = $cache->deleteTag();

    echo $ok ? "权限缓存已清理\n" : "权限缓存清理未生效\n";
} catch (\Throwable $e) {
    fwrite(STDERR, '权限缓存清理失败：' . $e->getMessage() . "\n");
    exit(1);
}