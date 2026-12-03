<?php

declare(strict_types=1);

namespace tests\unit\common\service;

use app\common\service\job\CoreJobs;
use app\common\service\maint\QueueJob;
use app\common\service\maint\RedisQueue;
use app\common\service\support\JobRegistry;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * 队列命名任务与核心任务注册验证.
 */
class QueueJobTest extends TestCase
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

    public function testCoreJobsRegisterQueueAndCronHandlers(): void
    {
        CoreJobs::register();

        foreach (['sms.send', 'mail.send', 'bot.send'] as $name) {
            $this->assertTrue(JobRegistry::has('queue', $name), "队列任务未注册：{$name}");
        }
        foreach (['cache:clear', 'queue:prune', 'cron:prune', 'demo:log'] as $name) {
            $this->assertTrue(JobRegistry::has('cron', $name), "计划任务未注册：{$name}");
        }
    }

    public function testQueueJobResolvesRegisteredNamedHandler(): void
    {
        $called = false;
        JobRegistry::register('queue', 'test.queue', static function (array $params) use (&$called): void {
            $called = $params['ok'] ?? false;
        });

        $job = new QueueJob(['__job' => 'test.queue', 'ok' => true], 0, 'default', 0);

        $handler = $this->resolveHandler($job);
        $this->assertIsCallable($handler);
        $handler(['ok' => true]);
        $this->assertTrue($called);
    }

    public function testQueueJobFallsBackToQueueHandler(): void
    {
        (new RedisQueue())->on('default', static fn (): string => 'legacy');

        $job = new QueueJob(['foo' => 'bar'], 0, 'default', 0);

        $handler = $this->resolveHandler($job);
        $this->assertIsCallable($handler);
        $this->assertSame('legacy', $handler([]));
    }

    public function testUnknownNamedJobReturnsNullInsteadOfQueueFallback(): void
    {
        (new RedisQueue())->on('default', static fn (): string => 'legacy');

        $job = new QueueJob(['__job' => 'not.registered'], 0, 'default', 0);

        $this->assertNull($this->resolveHandler($job));
    }

    private function resolveHandler(QueueJob $job): ?callable
    {
        $method = new ReflectionMethod($job, 'resolveHandler');
        return $method->invoke($job);
    }
}
