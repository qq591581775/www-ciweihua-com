<?php

declare(strict_types=1);

namespace app\adminapi\controller\admin;

use app\BaseController;
use app\common\logic\admin\AdminLogLogic;

/**
 * 管理员操作日志（后台）
 */
class LogController extends BaseController
{
    /**
     * 日志列表
     */
    public function lists()
    {
        $params = $this->request->get();
        $result = (new AdminLogLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 日志详情
     */
    public function detail()
    {
        $params = $this->request->get();
        $result = (new AdminLogLogic())->detail($params);

        return $this->success($result);
    }

    /**
     * 删除日志（支持单条与批量）
     */
    public function delete()
    {
        $params = ['id' => $this->request->post('id')];
        AdminLogLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }

    /**
     * 清空日志
     */
    public function clear()
    {
        AdminLogLogic::clear();

        return $this->success([], '已清空', 1);
    }
}
