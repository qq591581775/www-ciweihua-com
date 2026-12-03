<?php

declare(strict_types=1);

namespace tests\unit\common\logic\maint;

use app\common\exception\BusinessException;
use app\common\logic\maint\MaintQueueLogLogic;
use app\common\logic\maint\MaintQueueTaskLogic;
use app\common\model\maint\MaintQueueLog;
use app\common\model\maint\MaintQueueTask;
use tests\TestCase;

/**
 * 消息队列日志 / 任务逻辑测试
 */
class MaintQueueLogicTest extends TestCase
{
    /**
     * 建一条队列日志
     */
    private function makeLog(string $queue, int $status): int
    {
        return (int) MaintQueueLog::create([
            'task_id'     => 0,
            'queue'       => $queue,
            'status'      => $status,
            'message'     => '队列日志-' . mt_rand(1000, 9999),
        ])->id;
    }

    /**
     * 建一个队列任务
     */
    private function makeTask(string $queue, int $status, array $payload = []): int
    {
        return (int) MaintQueueTask::create([
            'queue'       => $queue,
            'payload'     => json_encode($payload ?: ['act' => 'demo']),
            'status'      => $status,
            'retry_count' => 0,
            'max_retry'   => 3,
            'available_at' => date('Y-m-d H:i:s'),
        ])->id;
    }

    /**
     * 日志列表：按队列与状态过滤，返回 status_desc
     */
    public function testLogListsFiltersAndDecorate(): void
    {
        $q = 'ql_' . mt_rand(1000, 9999);
        $this->makeLog($q, 0);
        $this->makeLog($q, 2);
        $this->makeLog('other_' . mt_rand(1000, 9999), 0);

        $result = (new MaintQueueLogLogic())->lists(['queue' => $q, 'status' => 0]);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        foreach ($result['lists'] as $item) {
            $this->assertSame($q, $item['queue']);
            $this->assertSame(0, $item['status']);
            $this->assertSame('入队', $item['status_desc']);
        }
    }

    /**
     * 日志列表：无过滤返回全部
     */
    public function testLogListsWithoutFilter(): void
    {
        $this->makeLog('ql_all_' . mt_rand(1000, 9999), 1);

        $result = (new MaintQueueLogLogic())->lists([]);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        $this->assertArrayHasKey('lists', $result);
    }

    /**
     * 任务列表：过滤 + payload 解析为数组 + status_desc
     */
    public function testTaskListsParsesPayload(): void
    {
        $q = 'qt_' . mt_rand(1000, 9999);
        $this->makeTask($q, 0, ['act' => 'send', 'id' => 7]);

        $result = (new MaintQueueTaskLogic())->lists(['queue' => $q]);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        foreach ($result['lists'] as $item) {
            $this->assertSame($q, $item['queue']);
            $this->assertSame('待处理', $item['status_desc']);
            $this->assertSame('send', $item['payload_arr']['act']);
        }
    }

    /**
     * 任务详情：存在返回 payload_arr；不存在抛异常
     */
    public function testTaskDetail(): void
    {
        $id = $this->makeTask('qt_detail_' . mt_rand(1000, 9999), 0, ['act' => 'x']);

        $detail = (new MaintQueueTaskLogic())->detail(['id' => $id]);
        $this->assertSame($id, (int) $detail['id']);
        $this->assertSame('x', $detail['payload_arr']['act']);
        $this->assertSame('待处理', $detail['status_desc']);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('任务不存在');
        (new MaintQueueTaskLogic())->detail(['id' => 99999999]);
    }

    /**
     * 任务删除：物理删除；空 id 抛参数错误
     */
    public function testTaskDelete(): void
    {
        $id = $this->makeTask('qt_del_' . mt_rand(1000, 9999), 0);
        (new MaintQueueTaskLogic())->delete(['id' => $id]);
        $this->assertNull(MaintQueueTask::find($id));

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('参数错误');
        (new MaintQueueTaskLogic())->delete(['id' => '']);
    }

    /**
     * 队列状态统计：按队列聚合 pending / done / failed
     */
    public function testTaskStat(): void
    {
        $q = 'qt_stat_' . mt_rand(1000, 9999);
        $this->makeTask($q, 0);
        $this->makeTask($q, 0);
        $this->makeTask($q, 2);
        $this->makeTask($q, 3);

        $stat = MaintQueueTaskLogic::stat();
        $row = null;
        foreach ($stat as $item) {
            if ($item['queue'] === $q) {
                $row = $item;
                break;
            }
        }
        $this->assertNotNull($row, '统计应包含新建队列');
        $this->assertGreaterThanOrEqual(2, $row['pending']);
        $this->assertGreaterThanOrEqual(1, $row['done']);
        $this->assertGreaterThanOrEqual(1, $row['failed']);
        $this->assertGreaterThanOrEqual(4, $row['total']);
    }
}
