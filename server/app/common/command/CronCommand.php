<?php

declare(strict_types=1);

namespace app\common\command;

use app\common\service\job\CoreJobs;
use app\common\service\maint\CronScheduler;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\console\input\Option;

/**
 * 计划任务调度命令
 *
 * 用法：
 *     php think cron:run                 # 常驻，每分钟扫一次到期任务
 *     php think cron:run --once          # 只扫一轮即退出（适合系统 crontab 每分钟调用）
 *     php think cron:run --sleep=30      # 自定义轮询间隔（秒）
 *     php think cron:run --limit=100     # 单轮最多执行任务数
 */
class CronCommand extends Command
{
    /**
     * 命令配置
     */
    protected function configure(): void
    {
        $this->setName('cron:run')
            ->setDescription('计划任务调度：扫描 maint_cron_task 并执行到期任务')
            ->addOption('once', null, Option::VALUE_NONE, '只执行一轮即退出')
            ->addOption('sleep', null, Option::VALUE_OPTIONAL, '轮询间隔秒数（默认 60）', '60')
            ->addOption('limit', null, Option::VALUE_OPTIONAL, '单轮最多执行任务数（默认 50）', '50');
    }

    /**
     * 命令执行
     *
     * @param Input  $input
     * @param Output $output
     * @return int
     */
    protected function execute(Input $input, Output $output): int
    {
        CoreJobs::register();

        $once  = (bool) $input->getOption('once');
        $sleep = max(5, (int) $input->getOption('sleep'));
        $limit = max(1, (int) $input->getOption('limit'));

        $output->writeln('[cron] 计划任务调度启动' . ($once ? '（单轮）' : '（常驻）'));

        do {
            $started = time();
            $results = CronScheduler::runDue($started, $limit);

            foreach ($results as $item) {
                $output->writeln(sprintf(
                    '[cron] #%d %s %s（%dms）%s',
                    $item['task_id'],
                    $item['name'],
                    1 === $item['status'] ? '<info>成功</info>' : '<error>失败</error>',
                    $item['duration'],
                    $item['output']
                ));
            }

            if ($once) {
                break;
            }

            // 按整分钟对齐，避免每分钟多次扫描
            $elapsed = time() - $started;
            sleep(max(5, $sleep - ($elapsed % $sleep)));
        } while (true);

        return 0;
    }
}
