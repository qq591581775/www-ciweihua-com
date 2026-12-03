<?php

declare(strict_types=1);

namespace app\common\command;

use app\common\service\maint\RedisQueue;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\console\input\Option;

/**
 * 手动投递消息命令（CLI 侧投递，与 HTTP 接口 queue/push 等价）.
 *
 * 用法：
 *     php think queue:publish --queue=orders --payload='{"order_id":123}'
 *     php think queue:publish --queue=default --payload='hello' --delay=10
 */
class PublishCommand extends Command
{
    /**
     * 命令配置.
     */
    protected function configure(): void
    {
        $this->setName('queue:publish')
            ->setDescription('手动投递一条消息到队列')
            ->addOption('queue', null, Option::VALUE_OPTIONAL, '队列名', 'default')
            ->addOption('payload', null, Option::VALUE_OPTIONAL, '负载(JSON 或字符串)', '{}')
            ->addOption('delay', null, Option::VALUE_OPTIONAL, '延迟秒数', '0');
    }

    /**
     * 命令执行.
     *
     * @param Input  $input
     * @param Output $output
     * @return int
     */
    protected function execute(Input $input, Output $output): int
    {
        $queue   = (string) $input->getOption('queue');
        $payload = (string) $input->getOption('payload');
        $delay   = (int) $input->getOption('delay');

        $data = json_decode($payload, true);
        if (!is_array($data)) {
            $data = ['message' => $payload];
        }

        $worker = new RedisQueue();
        $taskId = $worker->push($queue, $data, max(0, $delay));

        $output->writeln('<info>投递成功</info> 队列=' . $queue . ' 任务ID=' . $taskId);

        return 0;
    }
}
