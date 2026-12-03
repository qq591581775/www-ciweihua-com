<?php

declare(strict_types=1);

namespace app\index\controller;

use app\BaseController;
use think\Response;

/**
 * 站点入口控制器
 */
class IndexController extends BaseController
{
    /**
     * 站点首页
     *
     * @return Response
     */
    public function index(): Response
    {
        return $this->success([], 'index movesay');
    }
}
