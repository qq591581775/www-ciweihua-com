<?php

declare(strict_types=1);

namespace app\common\service\maint;

use think\facade\Db;
use think\queue\Job;
use app\common\service\support\JobRegistry;
use think\queue\ShouldQueue;

/**
 * 通用队列任务（接入官方 topthink/think-queue）.
 *
 * 业务侧通过 RedisQueue::push() 或直接 Queue::pushOn() 投递，
 * 官方 queue:work 消费时实例化本类并调用 handle()，在此回写
 * 核心的 maint_queue_task / maint_queue_log 审计表，实现「官方 Worker 编排 + 管理端可见」。
 *
 * 状态约定（与 maint_queue_task.status 一致）：
 *     0 待执行 / 1 处理中 / 2 成功 / 3 失败
 */
class QueueJob implements ShouldQueue
{
    /**
     * 任务负载.
     *
     * @var array<string,mixed>
     */
    protected array $payload;

    /**
     * 所属队列.
     */
    protected string $queue;

    /**
     * 审计任务 ID（maint_queue_task.id，投递时生成）.
     */
    protected int $taskId;

    /**
     * 构造：负载随 Job 序列化进队列.
     *
     * @param array<string,mixed> $payload
     * @param int                 $taskId  maint_queue_task 审计 ID
     * @param string              $queue   队列名
     */
    public function __construct(array $payload = [], int $taskId = 0, string $queue = 'default')
    {
        $this->payload = $payload;
        $this->taskId  = $taskId;
        $this->queue   = $queue;
    }

    /**
     * 任务处理入口（官方 Worker 调用）.
     *
     * @param Job $job 官方 Job 对象
     */
    public function handle(Job $job): void
    {
        $this->setTaskStatus(1, '处理中');

        $handler = self::resolveHandler();
        if ($handler === null) {
            $this->setTaskStatus(3, '失败：无处理器注册');
            $this->log(3, '失败：无处理器注册');
            $job->delete();

            return;
        }

        try {
            $handler($this->payload, $this->taskId);
            $this->setTaskStatus(2, '处理成功');
            $this->log(2, '处理成功');
            $job->delete();
        } catch (\Throwable $e) {
            $this->setTaskStatus(3, '处理失败：' . mb_substr($e->getMessage(), 0, 200));
            $this->log(3, '处理失败：' . mb_substr($e->getMessage(), 0, 400));
            // 抛出异常，官方 Worker 依据 --tries 决定是否重试 / 进失败表
            throw $e;
        }
    }

    /**
     * 解析处理器：优先按负载里的命名任务，其次按队列名.
     *
     * @return callable|null
     */
    private function resolveHandler(): ?callable
    {
        $job = $this->payload['__job'] ?? '';
        if (is_string($job) && '' !== $job) {
            return JobRegistry::handler('queue', $job);
        }

        return RedisQueue::handler($this->queue);
    }

    /**
     * 任务失败回调（官方 Worker 在超过重试次数后调用）.
     */
    public function failed(): void
    {
        $this->setTaskStatus(3, '处理失败：超过最大重试次数，任务已失败');
        $this->log(3, '处理失败：超过最大重试次数，任务已失败');
    }

    /**
     * 更新 maint_queue_task 状态.
     */
    private function setTaskStatus(int $status, string $error): void
    {
        try {
            Db::name('maint_queue_task')->where('id', $this->taskId)->update([
                'status'      => $status,
                'error'       => $error,
                'update_time' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
        }
    }

    /**
     * 写 maint_queue_log 执行日志.
     */
    private function log(int $status, string $message): void
    {
        try {
            Db::name('maint_queue_log')->insert([
                'task_id'     => $this->taskId,
                'queue'       => $this->queue,
                'status'      => $status,
                'message'     => $message,
                'create_time' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
        }
    }
}
