<?php

declare(strict_types=1);

namespace app\adminapi\controller\maint;

use app\BaseController;
use app\common\logic\maint\MaintQueueLogLogic;
use app\common\validate\maint\MaintQueueLogValidate;
use think\response\Json;

/**
 * 消息队列执行日志接口.
 *
 * URL：/adminapi/queueLog/<动作>
 */
class QueueLogController extends BaseController
{
    /**
     * 日志列表（GET）.
     *
     * @return Json
     */
    public function lists(): Json
    {
        $params = (new MaintQueueLogValidate())->goCheck('lists');
        $result = (new MaintQueueLogLogic())->lists($params);

        return $this->success($result);
    }
}
