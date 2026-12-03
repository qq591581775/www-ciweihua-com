<?php

declare(strict_types=1);

namespace app\adminapi\controller\maint;

use app\BaseController;
use app\common\logic\maint\MaintQueueTaskLogic;
use app\common\validate\maint\MaintQueueTaskValidate;
use think\response\Json;

/**
 * 消息队列任务管理接口.
 *
 * URL：/adminapi/queueTask/<动作>
 */
class QueueTaskController extends BaseController
{
    /**
     * 任务列表（GET）.
     *
     * @return Json
     */
    public function lists(): Json
    {
        $params = (new MaintQueueTaskValidate())->goCheck('lists');
        $result = (new MaintQueueTaskLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 任务详情（GET）.
     *
     * @return Json
     */
    public function detail(): Json
    {
        $params = (new MaintQueueTaskValidate())->goCheck('detail');
        $result = (new MaintQueueTaskLogic())->detail($params);

        return $this->success($result);
    }

    /**
     * 删除任务（POST，物理删除）.
     *
     * @return Json
     */
    public function delete(): Json
    {
        $params = (new MaintQueueTaskValidate())->post()->goCheck('delete');
        (new MaintQueueTaskLogic())->delete($params);

        return $this->success([], '删除成功', 1);
    }
}
