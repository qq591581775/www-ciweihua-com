<?php

namespace app\adminapi\controller\sys;

use app\BaseController;
use app\common\logic\sys\SysCityLogic;

/**
 * 行政区划管理
 *
 * URL：/adminapi/sys.city/<动作>
 */
class CityController extends BaseController
{
    /**
     * 列表
     */
    public function lists()
    {
        return $this->success(SysCityLogic::lists($this->request->get()));
    }

    /**
     * 全量树
     */
    public function tree()
    {
        return $this->success(SysCityLogic::tree());
    }

    /**
     * 详情
     */
    public function detail()
    {
        return $this->success(SysCityLogic::detail($this->request->get()));
    }

    /**
     * 新增
     */
    public function add()
    {
        $result = SysCityLogic::add($this->request->post());

        return $this->success($result, '添加成功', 1);
    }

    /**
     * 编辑
     */
    public function edit()
    {
        SysCityLogic::edit($this->request->post());

        return $this->success([], '编辑成功', 1);
    }

    /**
     * 删除
     */
    public function delete()
    {
        SysCityLogic::delete($this->request->post());

        return $this->success([], '删除成功', 1);
    }
}
