<?php

declare(strict_types=1);

namespace app\common\service\maint;

use think\facade\Db;
use think\facade\Queue;

/**
 * 基于官方 topthink/think-queue 的消息队列实现.
 *
 * 接入说明（核心底座，供所有业务域使用）：
 *     底层投递 / 消费 / 重试 / 延迟 / 失败管理全部交给官方 think-queue，
 *     Redis 连接与 Worker 编排由官方实现（phpredis，读 config/queue.php）。
 *     核心侧只保留业务模型：maint_queue_task（任务表）与 maint_queue_log（执行日志），
 *     供管理端查看任务状态与执行历史。
 *
 * 隔离点：不引入自己的 Redis 客户端，也不重复实现队列轮询，
 *     只通过官方 \think\facade\Queue 门面投递 Job 类。
 */
class RedisQueue implements QueueContract
{
    /** 任务处理函数注册表：queue => callable(payload, taskId) */
    private static array $handlers = [];

    /**
     * 投递任务（走官方 Queue 门面）.
     *
     * @param string $queue  队列名
     * @param array  $payload 任务负载
     * @param int    $delay  延迟秒数（0 立即）
     * @return int 审计任务 ID（maint_queue_task.id）
     */
    public function push(string $queue, array $payload, int $delay = 0): int
    {
        $taskId = $this->newTaskId();
        $this->recordTask($taskId, $queue, $payload, $delay);

        $job = new QueueJob($payload, $taskId, $queue);
        if ($delay > 0) {
            Queue::later($delay, $job, '', $queue);
        } else {
            Queue::push($job, '', $queue);
        }

        $this->log($taskId, $queue, 0, '入队成功');

        return $taskId;
    }

    /**
     * 投递命名任务（推荐业务使用）.
     *
     * @param string $job       任务名，须已在 JobRegistry('queue') 注册
     * @param array  $payload   任务参数
     * @param int    $delay     延迟秒数
     * @param string $queue     队列名
     * @return int 审计任务 ID
     */
    public function dispatch(string $job, array $payload = [], int $delay = 0, string $queue = 'default'): int
    {
        $payload['__job'] = $job;

        return $this->push($queue, $payload, $delay);
    }

    /**
     * 消费指定队列一次（兼容契约；正式消费建议用 queue:consume 命令包装官方 Worker）.
     *
     * @param string $queue 队列名
     */
    public function work(string $queue): void
    {
        // 交给官方 Worker 处理一条；由 QueueJob::handle() 回写 maint_queue_task / maint_queue_log
        $app = app();
        $worker = $app->make(\think\queue\Worker::class);
        $worker->runNextJob('redis', $queue, 0, 3, 0);
    }

    /**
     * 注册某队列的处理函数.
     *
     * @param string   $queue
     * @param callable $handler fn(array $payload, int $taskId): void
     */
    public function on(string $queue, callable $handler): void
    {
        self::$handlers[$queue] = $handler;
    }

    /**
     * 读取某队列的处理器（供 QueueJob::handle 消费）.
     *
     * @return callable|null
     */
    public static function handler(string $queue): ?callable
    {
        return self::$handlers[$queue] ?? null;
    }

    /**
     * 生成审计任务 ID（时间戳毫秒 + 3 位随机数，拼成 int）.
     */
    private function newTaskId(): int
    {
        return (int) (((int) (microtime(true) * 1000)) . str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT));
    }

    /**
     * 记录任务到 maint_queue_task 表.
     */
    private function recordTask(int $taskId, string $queue, array $payload, int $delay): void
    {
        try {
            Db::name('maint_queue_task')->insert([
                'id'           => $taskId,
                'queue'        => $queue,
                'payload'      => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'status'       => 0,
                'retry_count'  => 0,
                'max_retry'    => 3,
                'available_at' => date('Y-m-d H:i:s', time() + $delay),
                'create_time'  => date('Y-m-d H:i:s'),
                'update_time'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // 任务表写入失败不阻断入队（Redis 已有数据）
        }
    }

    /**
     * 写执行日志.
     */
    private function log(int $taskId, string $queue, int $status, string $message): void
    {
        try {
            Db::name('maint_queue_log')->insert([
                'task_id'     => $taskId,
                'queue'       => $queue,
                'status'      => $status,
                'message'     => $message,
                'create_time' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
        }
    }
}
