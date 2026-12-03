<?php

declare(strict_types=1);

namespace app\api\controller;

/**
 * 用户端默认控制器.
 */
class IndexController extends \app\BaseController
{
    /**
     * 免登录动作清单
     *
     * 写动作名（小写），'*' 表示整个控制器免登录。中间件在 config/route.php
     * 声明后全局生效，这里按动作精确豁免。
     *
     * @var array
     */
    protected array $noNeedLogin = ['*'];

    /**
     * 默认入口：站点基础信息.
     */
    public function index(): \think\response\Json
    {
        return $this->success([], 'api movesay');
    }
}
