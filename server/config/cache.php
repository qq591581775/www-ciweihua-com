<?php

// +----------------------------------------------------------------------
// | 缓存设置
// +----------------------------------------------------------------------

return [
    // 默认缓存驱动（PHP 需安装 redis 扩展，未装时可用 CACHE_DRIVER=file 回退到文件缓存）
    'default' => env('CACHE_DRIVER', 'redis'),

    // 缓存连接方式配置
    'stores'  => [
        'file' => [
            // 驱动方式
            'type'       => 'File',
            // 缓存保存目录（显式绝对路径，避免多实例构造时把应用名层层拼进路径）
            'path'       => app()->getRuntimePath() . 'cache',
            // 缓存前缀
            'prefix'     => '',
            // 缓存有效期 0表示永久缓存
            'expire'     => 0,
            // 缓存标签前缀
            'tag_prefix' => 'tag:',
            // 序列化机制 例如 ['serialize', 'unserialize']
            'serialize'  => [],
        ],
        'redis' => [
            // 驱动方式
            'type'       => 'Redis',
            // 服务器地址
            'host'       => env('REDIS_HOST', '127.0.0.1'),
            // 端口
            'port'       => (int) env('REDIS_PORT', 6379),
            // 密码（空为无密码）
            'password'   => env('REDIS_PASSWORD', ''),
            // 数据库序号（0-15）
            'select'     => (int) env('REDIS_SELECT', 0),
            // 超时时间（秒）
            'timeout'    => 0,
            // 长连接
            'persistent' => false,
            // 缓存前缀（多端/多项目隔离用）
            'prefix'     => env('REDIS_PREFIX', 'movesay_com:'),
            // 缓存有效期 0表示永久缓存
            'expire'     => 0,
            // 缓存标签前缀
            'tag_prefix' => 'tag:',
            // 序列化机制 例如 ['serialize', 'unserialize']
            'serialize'  => [],
        ],
        // 更多的缓存连接
    ],
];
