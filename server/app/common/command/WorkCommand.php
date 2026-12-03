<?php

declare(strict_types=1);

namespace app\common\command;

use app\common\service\job\CoreJobs;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\console\input\Option;
use think\queue\Worker;

/**
 * 消息队列消费命令（基于官方 topthink/think-queue 的常驻进程）.
 *
 * 用法：
 *     php think queue:consume                            # 常驻消费默认队列 default
 *     php think queue:consume --queue=orders             # 消费指定队列
 *     php think queue:consume --once                     # 只处理一条即退出（调试）
 *     php think queue:consume --connection=redis         # 指定连接（默认取 config/queue.php）
 *     php think queue:consume --memory=256 --timeout=60  # 内存 / 超时守卫
 *     php think queue:consume --tries=3                  # 失败重试次数
 *
 * 处理器由 CoreJobs 注册（命名任务），业务也可对同一队列注册闭包处理器：
 *     (new RedisQueue())->on('orders', fn(array $payload, int $taskId) => ...)
 */
class WorkCommand extends Command
{
    /**
     * 命令配置
     */
    protected function configure(): void
    {
        $this->setName('queue:consume')
            ->setDescription('消息队列消费进程：基于官方 think-queue Worker 常驻消费')
            ->addOption('connection', null, Option::VALUE_OPTIONAL, '队列连接（默认取 config/queue.php default）', '')
            ->addOption('queue', null, Option::VALUE_OPTIONAL, '队列名（默认 default）', 'default')
            ->addOption('once', null, Option::VALUE_NONE, '只处理一条即退出（调试用）')
            ->addOption('memory', null, Option::VALUE_OPTIONAL, '内存上限 MB（超过退出，默认 128）', '128')
            ->addOption('timeout', null, Option::VALUE_OPTIONAL, '单任务超时秒数（默认 60）', '60')
            ->addOption('tries', null, Option::VALUE_OPTIONAL, '失败重试次数（默认 3）', '3')
            ->addOption('sleep', null, Option::VALUE_OPTIONAL, '空闲等待秒数（默认 3）', '3')
            ->addOption('delay', null, Option::VALUE_OPTIONAL, '重试延迟秒数（默认 0）', '0');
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
        $connection = (string) $input->getOption('connection');
        $connection = '' !== $connection ? $connection : (string) config('queue.default', 'redis');
        $queue      = (string) $input->getOption('queue');
        $once       = (bool) $input->getOption('once');
        $memory     = (int) $input->getOption('memory');
        $timeout    = (int) $input->getOption('timeout');
        $tries      = (int) $input->getOption('tries');
        $sleep      = (int) $input->getOption('sleep');
        $delay      = (int) $input->getOption('delay');

        // 注册核心命名任务：sms.send / mail.send / bot.send
        CoreJobs::register();

        /** @var Worker $worker */
        $worker = app()->make(Worker::class);

        $output->writeln(sprintf(
            '[queue] 开始消费连接 <info>%s</info> 队列 <info>%s</info>（Ctrl+C 退出）',
            $connection,
            $queue
        ));

        if ($once) {
            $worker->runNextJob($connection, $queue, $delay, $sleep, $tries);
            $output->writeln('[queue] once 模式，处理一条后退出');

            return 0;
        }

        $worker->daemon($connection, $queue, $delay, $sleep, $tries, $memory, $timeout);

        return 0;
    }
}
