<?php

declare(strict_types=1);

namespace app\adminapi\controller\maint;

use app\BaseController;
use app\common\logic\maint\MaintQueueTaskLogic;
use app\common\service\job\CoreJobs;
use app\common\service\maint\RedisQueue;
use app\common\service\support\JobRegistry;
use app\common\validate\maint\MaintQueueTaskValidate;
use think\response\Json;

/**
 * 消息队列投递接口.
 *
 * URL：/adminapi/queue/<动作>
 */
class QueueController extends BaseController
{
    /**
     * 队列状态（GET）：各队列待处理数量.
     *
     * @return Json
     */
    public function stat(): Json
    {
        $result = MaintQueueTaskLogic::stat();

        return $this->success($result, '');
    }

    /**
     * 命名任务选项（GET）：queue.send / sms.send / mail.send / bot.send
     *
     * @return Json
     */
    public function options(): Json
    {
        CoreJobs::register();

        return $this->success(JobRegistry::options('queue'), '');
    }

    /**
     * 投递一个任务（POST）.
     *
     * 参数：queue(必填) payload(json 可选) delay(秒，可选)
     *
     * @return Json
     */
    public function push(): Json
    {
        $params = (new MaintQueueTaskValidate())->post()->goCheck('push');

        $data = is_string($params['payload']) ? json_decode($params['payload'], true) : ($params['payload'] ?? '');
        if (!is_array($data)) {
            $data = ['message' => (string) ($params['payload'] ?? '')];
        }

        $queueService = new RedisQueue();
        $job          = trim((string) ($params['job'] ?? ''));
        $queue        = trim((string) ($params['queue'] ?? 'default')) ?: 'default';
        $delay        = max(0, (int) ($params['delay'] ?? 0));

        if ('' !== $job) {
            CoreJobs::register();
            if (!JobRegistry::has('queue', $job)) {
                throw new \app\common\exception\BusinessException('未知的队列任务：' . $job);
            }
            $taskId = $queueService->dispatch($job, $data, $delay, $queue);
        } else {
            $taskId = $queueService->push($queue, $data, $delay);
        }

        return $this->success(['task_id' => $taskId, 'job' => $job, 'queue' => $queue], '投递成功', 1);
    }
}
