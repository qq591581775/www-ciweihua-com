<?php

namespace app\adminapi\controller\sys;

use app\BaseController;
use app\common\logic\sys\SysNoticeLogLogic;

/**
 * 系统通知记录
 *
 * URL：/adminapi/sys.noticeLog/<动作>
 */
class NoticeLogController extends BaseController
{
    /**
     * 列表
     */
    public function lists()
    {
        return $this->success(SysNoticeLogLogic::lists($this->request->get()));
    }

    /**
     * 详情
     */
    public function detail()
    {
        return $this->success(SysNoticeLogLogic::detail($this->request->get()));
    }
}
