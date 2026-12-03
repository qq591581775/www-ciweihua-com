<?php

declare(strict_types=1);

namespace tests\unit\common\service;

use app\common\model\maint\MaintCronLog;
use app\common\model\maint\MaintCronTask;
use app\common\service\maint\CronScheduler;
use app\common\service\support\JobRegistry;
use tests\TestCase;
use think\facade\Db;

/**
 * 计划任务调度、日志与失败隔离测试
 */
class CronSchedulerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        JobRegistry::reset();
    }

    protected function tearDown(): void
    {
        JobRegistry::reset();
        parent::tearDown();
    }

    public function testDueTaskRunsAndReschedules(): void
    {
        $calls = 0;
        JobRegistry::register('cron', 'test:ok', static function (array $params) use (&$calls): string {
            ++$calls;

            return 'ok:' . (string) ($params['tag'] ?? '');
        });

        $now  = time();
        $task = MaintCronTask::create([
            'name'       => '测试计划任务',
            'handler'    => 'test:ok',
            'params'     => json_encode(['tag' => 'cron']),
            'cron'       => '* * * * *',
            'status'     => 1,
            'next_run_at' => $now - 30,
        ]);

        $result = CronScheduler::runDue($now, 10);
        self::assertCount(1, $result);
        self::assertSame(1, $result[0]['status']);
        self::assertSame('ok:cron', $result[0]['output']);
        self::assertSame(1, $calls);

        $fresh = MaintCronTask::find((int) $task->id);
        self::assertSame(1, (int) $fresh->last_status);
        self::assertSame(1, (int) $fresh->run_count);
        self::assertGreaterThan($now, (int) $fresh->next_run_at);

        $log = MaintCronLog::where('task_id', (int) $task->id)->find();
        self::assertNotNull($log);
        self::assertSame(1, (int) $log->status);
        self::assertSame('ok:cron', (string) $log->output);
    }

    public function testManualRunKeepsSchedule(): void
    {
        JobRegistry::register('cron', 'test:manual', static fn (): string => 'manual-ok');

        $next = time() + 3600;
        $task = MaintCronTask::create([
            'name'        => '手动执行任务',
            'handler'     => 'test:manual',
            'params'      => '{}',
            'cron'        => '0 * * * *',
            'status'      => 1,
            'next_run_at' => $next,
        ]);

        $result = CronScheduler::run($task, false, time());
        self::assertSame(1, $result['status']);
        self::assertSame($next, (int) MaintCronTask::find((int) $task->id)->next_run_at);
    }

    public function testFailingTaskIsLoggedAndDoesNotBreakNextTask(): void
    {
        JobRegistry::register('cron', 'test:fail', static function (): void {
            throw new \RuntimeException('处理器爆炸');
        });
        JobRegistry::register('cron', 'test:ok', static fn (): string => 'still-ok');

        $now = time();
        MaintCronTask::create([
            'name'        => '失败任务',
            'handler'     => 'test:fail',
            'params'      => '{}',
            'cron'        => '* * * * *',
            'status'      => 1,
            'next_run_at' => $now - 20,
        ]);
        MaintCronTask::create([
            'name'        => '后续任务',
            'handler'     => 'test:ok',
            'params'      => '{}',
            'cron'        => '* * * * *',
            'status'      => 1,
            'next_run_at' => $now - 10,
        ]);

        $result = CronScheduler::runDue($now, 10);
        self::assertCount(2, $result);
        self::assertSame(2, $result[0]['status']);
        self::assertStringContainsString('处理器爆炸', $result[0]['output']);
        self::assertSame(1, $result[1]['status']);
    }

    public function testPruneOldLogs(): void
    {
        $taskId = (int) MaintCronTask::create([
            'name'        => '日志清理任务',
            'handler'     => 'test:ok',
            'params'      => '{}',
            'cron'        => '0 0 * * *',
            'status'      => 1,
            'next_run_at' => time(),
        ])->id;

        Db::name('maint_cron_log')->insert([
            'task_id'    => $taskId,
            'status'     => 1,
            'output'     => 'old',
            'duration'   => 1,
            'create_time' => time() - 40 * 86400,
        ]);

        self::assertSame(1, CronScheduler::pruneLogs(30));
    }
}
