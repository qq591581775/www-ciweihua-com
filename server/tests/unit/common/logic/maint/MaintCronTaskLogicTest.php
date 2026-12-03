<?php

declare(strict_types=1);

namespace tests\unit\common\logic\maint;

use app\common\exception\BusinessException;
use app\common\logic\maint\MaintCronTaskLogic;
use app\common\model\maint\MaintCronLog;
use app\common\model\maint\MaintCronTask;
use tests\TestCase;

/**
 * 计划任务逻辑测试：列表、详情、增删改、启停、立即执行、日志、统计、处理器选项
 */
class MaintCronTaskLogicTest extends TestCase
{
    /**
     * 建一个计划任务
     */
    private function makeTask(array $overrides = []): MaintCronTask
    {
        $base = [
            'name'    => '任务-' . mt_rand(1000, 9999),
            'handler' => 'demo:log',
            'params'  => '{"message":"hi"}',
            'cron'    => '0 * * * *',
            'status'  => 1,
        ];

        return MaintCronTask::create(array_merge($base, $overrides));
    }

    /**
     * 建一条执行日志
     */
    private function makeLog(int $taskId, int $status = 1, string $output = 'ok'): MaintCronLog
    {
        return MaintCronLog::create([
            'task_id'  => $taskId,
            'status'   => $status,
            'output'   => $output,
            'duration' => 10,
        ]);
    }

    /**
     * 列表：按名称过滤，带 status_desc / last_status_desc / params_arr
     */
    public function testLists(): void
    {
        $task = $this->makeTask(['name' => '列表-过滤']);
        $this->makeTask(['name' => '列表-无关']);

        $result = (new MaintCronTaskLogic())->lists(['name' => '列表-过滤']);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        foreach ($result['lists'] as $item) {
            $this->assertSame('列表-过滤', $item['name']);
            $this->assertSame('启用', $item['status_desc']);
            $this->assertSame('未执行', $item['last_status_desc']);
            $this->assertArrayHasKey('params_arr', $item);
        }
        $this->assertSame((int) $task->id, (int) $result['lists'][0]['id']);
    }

    /**
     * 详情：存在返回；不存在抛「计划任务不存在」
     */
    public function testDetail(): void
    {
        $task = $this->makeTask();

        $detail = (new MaintCronTaskLogic())->detail(['id' => (int) $task->id]);
        $this->assertSame('demo:log', $detail['handler']);
        $this->assertSame(['message' => 'hi'], $detail['params_arr']);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('计划任务不存在');
        (new MaintCronTaskLogic())->detail(['id' => 99999999]);
    }

    /**
     * 新增：合法 cron + 已注册 handler；非法 cron / 未知 handler 被拦
     */
    public function testAdd(): void
    {
        $id = (new MaintCronTaskLogic())->add([
            'name'    => '新增-任务',
            'handler' => 'demo:log',
            'params'  => ['message' => 'abc'],
            'cron'    => '*/5 * * * *',
            'status'  => 1,
        ]);

        $task = MaintCronTask::find($id);
        $this->assertSame('新增-任务', $task->name);
        $this->assertSame('{"message":"abc"}', $task->params);
        $this->assertGreaterThan(0, (int) $task->next_run_at);
    }

    /**
     * 新增：非法 cron 表达式被拦
     */
    public function testAddInvalidCronThrows(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('Cron 表达式不合法');

        (new MaintCronTaskLogic())->add([
            'name'    => 'x',
            'handler' => 'demo:log',
            'params'  => [],
            'cron'    => 'not a cron',
            'status'  => 1,
        ]);
    }

    /**
     * 新增：未注册的处理器被拦
     */
    public function testAddUnknownHandlerThrows(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('未知的任务处理器');

        (new MaintCronTaskLogic())->add([
            'name'    => 'x',
            'handler' => 'nope:missing',
            'params'  => [],
            'cron'    => '0 * * * *',
            'status'  => 1,
        ]);
    }

    /**
     * 编辑：更新字段并按 cron 重排下次执行；缺失抛「计划任务不存在」
     */
    public function testEdit(): void
    {
        $task = $this->makeTask();

        (new MaintCronTaskLogic())->edit([
            'id'      => (int) $task->id,
            'name'    => '编辑-新名',
            'handler' => 'demo:log',
            'params'  => '{"message":"x"}',
            'cron'    => '30 * * * *',
            'status'  => 0,
        ]);

        $this->assertSame('编辑-新名', MaintCronTask::find((int) $task->id)->name);
        $this->assertSame(0, (int) MaintCronTask::find((int) $task->id)->status);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('计划任务不存在');
        (new MaintCronTaskLogic())->edit([
            'id'      => 99999999,
            'name'    => 'x',
            'handler' => 'demo:log',
            'params'  => [],
            'cron'    => '0 * * * *',
            'status'  => 1,
        ]);
    }

    /**
     * 删除：物理删除；空 id 抛「参数错误」
     */
    public function testDelete(): void
    {
        $task = $this->makeTask();
        $id = (int) $task->id;

        (new MaintCronTaskLogic())->delete(['id' => $id]);

        $this->assertNull(MaintCronTask::find($id));

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('参数错误');
        (new MaintCronTaskLogic())->delete(['id' => 0]);
    }

    /**
     * 启停：启用重排下次执行，停用不改；缺失抛「计划任务不存在」
     */
    public function testUpdateToggle(): void
    {
        $task = $this->makeTask(['status' => 0]);
        $oldNext = (int) $task->next_run_at;

        (new MaintCronTaskLogic())->update(['id' => (int) $task->id, 'status' => 1]);
        $this->assertSame(1, (int) MaintCronTask::find((int) $task->id)->status);
        $this->assertGreaterThan(0, (int) MaintCronTask::find((int) $task->id)->next_run_at);

        (new MaintCronTaskLogic())->update(['id' => (int) $task->id, 'status' => 0]);
        $this->assertSame(0, (int) MaintCronTask::find((int) $task->id)->status);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('计划任务不存在');
        (new MaintCronTaskLogic())->update(['id' => 99999999, 'status' => 1]);
    }

    /**
     * 立即执行：写入执行日志与 last_* 回写
     */
    public function testRunNow(): void
    {
        $task = $this->makeTask(['params' => '{"message":"立即执行"}']);

        $result = (new MaintCronTaskLogic())->runNow(['id' => (int) $task->id]);

        $this->assertSame((int) $task->id, $result['task_id']);
        $this->assertSame(1, $result['status']);
        $this->assertSame(1, (int) MaintCronTask::find((int) $task->id)->last_status);
        $this->assertSame(1, (int) MaintCronTask::find((int) $task->id)->run_count);
        $this->assertSame((int) $task->id, (int) MaintCronLog::where('task_id', (int) $task->id)->value('task_id'));
    }

    /**
     * 立即执行：缺失任务抛「计划任务不存在」
     */
    public function testRunNowMissingThrows(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('计划任务不存在');

        (new MaintCronTaskLogic())->runNow(['id' => 99999999]);
    }

    /**
     * 日志列表：按任务过滤，带 status_desc
     */
    public function testLogLists(): void
    {
        $task = $this->makeTask();
        $this->makeLog((int) $task->id, 1, '成功输出');
        $this->makeLog((int) $task->id, 2, '失败输出');
        $other = $this->makeTask();
        $this->makeLog((int) $other->id, 1);

        $result = (new MaintCronTaskLogic())->logLists(['task_id' => (int) $task->id]);

        $this->assertSame(2, $result['count']);
        foreach ($result['lists'] as $item) {
            $this->assertSame((int) $task->id, (int) $item['task_id']);
            $this->assertContains($item['status_desc'], ['成功', '失败']);
        }
    }

    /**
     * 统计：总数 / 启用 / 停用 / 失败
     */
    public function testStat(): void
    {
        $this->makeTask(['status' => 1, 'last_status' => 1]);
        $this->makeTask(['status' => 1, 'last_status' => 2]);
        $this->makeTask(['status' => 0]);

        $stat = MaintCronTaskLogic::stat();

        $this->assertGreaterThanOrEqual(3, $stat['total']);
        $this->assertGreaterThanOrEqual(2, $stat['enabled']);
        $this->assertGreaterThanOrEqual(1, $stat['disabled']);
        $this->assertGreaterThanOrEqual(1, $stat['failed']);
    }

    /**
     * 处理器选项：含演示任务
     */
    public function testOptions(): void
    {
        $options = (new MaintCronTaskLogic())->options();

        $this->assertArrayHasKey('demo:log', $options);
        $this->assertSame('演示任务', $options['demo:log']);
    }
}
