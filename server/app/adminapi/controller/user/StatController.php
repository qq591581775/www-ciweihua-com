<?php

namespace app\adminapi\controller\user;

use app\common\logic\user\UserStatLogic;

/**
 * 用户统计看板控制器
 */
class StatController extends \app\BaseController
{
    /**
     * 用户统计看板数据
     */
    public function index()
    {
        $params = $this->request->get();
        $result = (new UserStatLogic())->index($params);

        return $this->success($result);
    }
}
