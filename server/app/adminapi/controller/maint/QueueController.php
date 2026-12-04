<?php

declare(strict_types=1);

namespace app\adminapi\controller\maint;

use app\BaseController;
use app\common\logic\maint\MaintQueueLogic;
use app\common\validate\maint\MaintQueueValidate;
use think\response\Json;

/**
 * 消息队列任务管理接口.
 *
 * URL：/adminapi/maint.queue/<动作>
 */
class QueueController extends BaseController
{
    /**
     * 任务列表（GET）.
     *
     * @return Json
     */
    public function lists(): Json
    {
        $params = (new MaintQueueValidate())->goCheck('lists');
        $result = (new MaintQueueLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 任务详情（GET）.
     *
     * @return Json
     */
    public function detail(): Json
    {
        $params = (new MaintQueueValidate())->goCheck('detail');
        $result = (new MaintQueueLogic())->detail($params);

        return $this->success($result);
    }

    /**
     * 删除任务（POST，物理删除）.
     *
     * @return Json
     */
    public function delete(): Json
    {
        $params = (new MaintQueueValidate())->post()->goCheck('delete');
        (new MaintQueueLogic())->delete($params);

        return $this->success([], '删除成功', 1);
    }
}
