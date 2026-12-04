<?php

namespace app\adminapi\controller\sys;

use app\BaseController;
use app\common\logic\sys\SysNoticeLogic;

/**
 * 系统通知配置
 *
 * URL：/adminapi/sys.notice/<动作>
 */
class NoticeController extends BaseController
{
    /**
     * 列表
     */
    public function lists()
    {
        return $this->success(SysNoticeLogic::lists($this->request->get()));
    }

    /**
     * 详情
     */
    public function detail()
    {
        return $this->success(SysNoticeLogic::detail($this->request->get()));
    }

    /**
     * 新增
     */
    public function add()
    {
        return $this->success(SysNoticeLogic::add($this->request->post()), '添加成功', 1);
    }

    /**
     * 编辑
     */
    public function edit()
    {
        SysNoticeLogic::edit($this->request->post());

        return $this->success([], '编辑成功', 1);
    }

    /**
     * 删除
     */
    public function delete()
    {
        SysNoticeLogic::delete($this->request->post());

        return $this->success([], '删除成功', 1);
    }

    /**
     * 发送测试
     */
    public function sendTest()
    {
        SysNoticeLogic::sendTest($this->request->post());

        return $this->success([], '已提交发送', 1);
    }
}
