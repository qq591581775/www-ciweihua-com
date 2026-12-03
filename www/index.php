<?php
// +----------------------------------------------------------------------
// | 站点入口：站点根为 www/，框架目录在 ../server
// +----------------------------------------------------------------------

use think\App;

require dirname(__DIR__) . '/server/vendor/autoload.php';

$http = (new App(dirname(__DIR__) . '/server'))->http;

$response = $http->run();

$response->send();

$http->end($response);
