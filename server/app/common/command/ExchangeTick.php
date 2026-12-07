<?php

declare(strict_types=1);

namespace app\common\command;

use app\common\service\exchange\MarketEngine;
use think\console\Command;
use think\console\Input;
use think\console\Output;

/**
 * 鲜花交易所行情推进
 *
 * 用法：php think exchange:tick
 * 由计划任务（handler=exchange:tick，每分钟）或系统 crontab 调用；
 * 接口读取时的懒推进已覆盖访客场景，这个命令负责无人访问时行情继续走。
 */
class ExchangeTick extends Command
{
    protected function configure(): void
    {
        $this->setName('exchange:tick')
            ->setDescription('推进鲜花交易所行情一步');
    }

    protected function execute(Input $input, Output $output): int
    {
        $result = MarketEngine::tickAll();

        $output->writeln(sprintf(
            '[exchange] 推进 %d 个品种 @ %s',
            $result['markets'],
            date('Y-m-d H:i:s', $result['time'])
        ));

        return 0;
    }
}
