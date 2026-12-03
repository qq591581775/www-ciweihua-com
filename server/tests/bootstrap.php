<?php

declare(strict_types=1);

// 单元测试引导文件：初始化 ThinkPHP 应用，供 Logic 层测试使用

require __DIR__ . '/../vendor/autoload.php';

use think\App;

$app = new App();
$app->initialize();

// 七牛 SDK（qiniu/php-sdk 7.14）在 PHP 8.4 下多处隐式 nullable 参数触发 E_DEPRECATED，
// ThinkPHP 的 Error handler 会把它升级成异常。这些是 SDK 自身的兼容问题，业务无法规避，
// 线上为 PHP 8.2 无此问题；测试环境（8.4）统一抑制 E_DEPRECATED，避免误报失败。
error_reporting(E_ALL & ~E_DEPRECATED);
