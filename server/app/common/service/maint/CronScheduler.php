<?php

declare(strict_types=1);

namespace app\common\service\maint;

use app\common\model\maint\MaintCronLog;
use app\common\model\maint\MaintCronTask;
use app\common\service\maint\CronExpression;
use app\common\service\support\JobRegistry;
use think\facade\Db;

/**
 * 计划任务调度器.
 *
 * 调度口径：任务表只存 cron 表达式与下次执行时间，命令每分钟扫一次到期任务；
 * 执行结果写 maint_cron_log，任务行上的 last_* 用于后台快速展示。
 * 处理器从 JobRegistry('cron') 取，不在数据库里存类名，避免后台改库即执行任意代码。
 */
final class CronScheduler
{
    /**
     * 计算并写入下次执行时间.
     *
     * @param MaintCronTask $task
     * @param int|null    $from 从哪个时刻起算
     */
    public static function scheduleNext(MaintCronTask $task, ?int $from = null): void
    {
        $next = CronExpression::next((string) $task->getAttr('cron'), $from ?? time());
        $task->setAttr('next_run_at', $next ?? 0);
    }

    /**
     * 取出到期任务.
     *
     * @param int $now   当前时间戳
     * @param int $limit 单轮最多执行数
     * @return array<int,MaintCronTask>
     */
    public static function due(int $now, int $limit = 50): array
    {
        $rows = MaintCronTask::where('status', 1)
            ->where('next_run_at', '>', 0)
            ->where('next_run_at', '<=', $now)
            ->order('next_run_at', 'asc')
            ->limit(max(1, $limit))
            ->select();

        return $rows->all();
    }

    /**
     * 执行一轮到期任务.
     *
     * @return array<int,array{task_id:int,name:string,status:int,output:string,duration:int}>
     */
    public static function runDue(?int $now = null, int $limit = 50): array
    {
        $now    = $now ?? time();
        $result = [];

        foreach (self::due($now, $limit) as $task) {
            $result[] = self::run($task, true, $now);
        }

        return $result;
    }

    /**
     * 执行单个任务.
     *
     * @param MaintCronTask $task       任务
     * @param bool        $reschedule 是否按 cron 重排下次执行（手动执行传 false）
     * @param int|null    $now        当前时间
     * @return array{task_id:int,name:string,status:int,output:string,duration:int}
     */
    public static function run(MaintCronTask $task, bool $reschedule = true, ?int $now = null): array
    {
        $now      = $now ?? time();
        $started  = microtime(true);
        $params   = json_decode((string) $task->getAttr('params'), true);
        $params   = is_array($params) ? $params : [];
        $status   = 1;
        $output   = '';

        try {
            $result = JobRegistry::run('cron', (string) $task->getAttr('handler'), $params);
            $output = is_scalar($result) ? (string) $result : (string) json_encode($result, JSON_UNESCAPED_UNICODE);
            if ('' === $output) {
                $output = '执行成功';
            }
        } catch (\Throwable $e) {
            $status = 2;
            $output = mb_substr($e->getMessage(), 0, 900);
        }

        $duration = (int) round((microtime(true) - $started) * 1000);

        // 任务行与日志都写库；日志失败不影响任务状态回写
        $task->setAttr('last_run_at', $now);
        $task->setAttr('last_status', $status);
        $task->setAttr('last_error', 2 === $status ? mb_substr($output, 0, 480) : '');
        $task->setAttr('run_count', (int) $task->getAttr('run_count') + 1);
        if ($reschedule) {
            self::scheduleNext($task, $now);
        }
        $task->save();

        try {
            MaintCronLog::create([
                'task_id' => (int) $task->getAttr('id'),
                'status'  => $status,
                'output'  => $output,
                'duration' => $duration,
            ]);
        } catch (\Throwable $e) {
            trace('[cron] 写入执行日志失败：' . $e->getMessage(), 'error');
        }

        return [
            'task_id'  => (int) $task->getAttr('id'),
            'name'     => (string) $task->getAttr('name'),
            'status'   => $status,
            'output'   => $output,
            'duration' => $duration,
        ];
    }

    /**
     * 清理历史执行日志.
     *
     * @param int $days 保留天数
     */
    public static function pruneLogs(int $days = 30): int
    {
        $before = time() - max(1, $days) * 86400;

        return (int) Db::name('maint_cron_log')->where('create_time', '<', $before)->delete();
    }
}
