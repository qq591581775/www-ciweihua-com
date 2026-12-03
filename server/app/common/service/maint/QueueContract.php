<?php

declare(strict_types=1);

namespace app\common\service\maint;

/**
 * 消息队列契约.
 *
 * 业务侧通过容器注入或直接 new RedisQueue() 使用，不依赖插件机制。
 */
interface QueueContract
{
    /**
     * 投递任务到队列.
     *
     * @param string $queue  队列名
     * @param array  $payload 任务负载
     * @param int    $delay  延迟秒数（0 表示立即）
     * @return int 任务 ID
     */
    public function push(string $queue, array $payload, int $delay = 0): int;

    /**
     * 消费指定队列.
     *
     * @param string $queue 队列名
     * @return void
     */
    public function work(string $queue): void;
}
