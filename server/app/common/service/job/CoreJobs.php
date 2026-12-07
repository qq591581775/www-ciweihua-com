<?php

declare(strict_types=1);

namespace app\common\service\job;

use app\common\logic\cms\CmsArticleLogic;
use app\common\service\bot\BotManager;
use app\common\service\exchange\MarketEngine;
use app\common\service\maint\CronScheduler;
use app\common\service\mail\MailService;
use app\common\service\sms\SmsService;
use app\common\service\support\JobRegistry;
use think\facade\Cache;
use think\facade\Db;

/**
 * 核心内置任务注册.
 *
 * 队列消费进程与计划任务命令启动时调用一次；业务侧只需按任务名投递，
 * 不需要在投递端把类名 / 闭包塞进队列负载。
 */
final class CoreJobs
{
    /**
     * 注册全部核心任务（幂等）.
     */
    public static function register(): void
    {
        self::registerQueueJobs();
        self::registerCronJobs();
    }

    /**
     * 队列任务：短信 / 邮件 / 机器人.
     */
    private static function registerQueueJobs(): void
    {
        JobRegistry::register('queue', 'sms.send', static function (array $params): void {
            SmsService::send(
                (string) ($params['mobile'] ?? ''),
                (string) ($params['scene'] ?? ''),
                (array) ($params['params'] ?? []),
                (string) ($params['content'] ?? '')
            );
        }, '短信发送');

        JobRegistry::register('queue', 'mail.send', static function (array $params): void {
            MailService::send(
                (string) ($params['to'] ?? ''),
                (string) ($params['subject'] ?? ''),
                (string) ($params['html'] ?? ''),
                (string) ($params['scene'] ?? 'test'),
                (string) ($params['content'] ?? '')
            );
        }, '邮件发送');

        JobRegistry::register('queue', 'bot.send', static function (array $params): void {
            BotManager::send(
                (string) ($params['channel'] ?? ''),
                (string) ($params['content'] ?? ''),
                (string) ($params['type'] ?? 'text'),
                (string) ($params['title'] ?? '')
            );
        }, '机器人消息发送');
    }

    /**
     * 计划任务：缓存 / 队列清理 / 文章发布.
     */
    private static function registerCronJobs(): void
    {
        JobRegistry::register('cron', 'cache:clear', static function (): string {
            Cache::clear();

            return '缓存已清除';
        }, '清除缓存');

        JobRegistry::register('cron', 'queue:prune', static function (array $params): string {
            $days  = max(1, (int) ($params['days'] ?? 7));
            $before = date('Y-m-d H:i:s', time() - $days * 86400);
            $tasks = Db::name('maint_queue')->where('create_time', '<', $before)->delete();
            $logs  = Db::name('maint_queue_log')->where('create_time', '<', $before)->delete();

            return sprintf('清理队列任务 %d 条、日志 %d 条', $tasks, $logs);
        }, '清理历史队列');

        JobRegistry::register('cron', 'cron:prune', static function (array $params): string {
            $days = max(1, (int) ($params['days'] ?? 30));

            return sprintf('清理计划任务日志 %d 条', CronScheduler::pruneLogs($days));
        }, '清理计划任务日志');

        JobRegistry::register('cron', 'cms:publish', static function (): string {
            return sprintf('发布到期文章 %d 篇', CmsArticleLogic::publishDue());
        }, '发布到期文章');

        JobRegistry::register('cron', 'exchange:tick', static function (): string {
            $result = MarketEngine::tickAll();

            return sprintf('行情推进 %d 个品种', $result['markets']);
        }, '鲜花交易所行情推进');

        JobRegistry::register('cron', 'demo:log', static function (array $params): string {
            return (string) ($params['message'] ?? '计划任务运行正常');
        }, '演示任务');
    }
}
