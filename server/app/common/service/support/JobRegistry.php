<?php

declare(strict_types=1);

namespace app\common\service\support;

use app\common\exception\BusinessException;

/**
 * 命名任务注册表.
 *
 * 消息队列与计划任务共用：投递 / 调度只携带「任务名 + 参数」，
 * 真正的处理器在消费进程启动时由 CoreJobs 注册，避免把闭包序列化进队列。
 * 插件可在 boot 阶段向同一注册表追加任务。
 */
final class JobRegistry
{
    /** @var array<string, array<string, callable>> domain => [name => handler] */
    private static array $handlers = [];

    /** @var array<string, array<string, string>> domain => [name => label] */
    private static array $labels = [];

    /**
     * 注册任务处理器.
     *
     * @param string   $domain  域：queue / cron
     * @param string   $name    任务名
     * @param callable $handler fn(array $params): mixed
     * @param string   $label   展示名
     */
    public static function register(string $domain, string $name, callable $handler, string $label = ''): void
    {
        self::$handlers[$domain][$name] = $handler;
        self::$labels[$domain][$name]   = '' !== $label ? $label : $name;
    }

    public static function has(string $domain, string $name): bool
    {
        return isset(self::$handlers[$domain][$name]);
    }

    /**
     * 读取处理器.
     */
    public static function handler(string $domain, string $name): ?callable
    {
        return self::$handlers[$domain][$name] ?? null;
    }

    /**
     * 执行任务，未注册直接抛业务异常.
     *
     * @param array<string,mixed> $params
     * @return mixed
     *
     * @throws BusinessException
     */
    public static function run(string $domain, string $name, array $params = []): mixed
    {
        $handler = self::handler($domain, $name);
        if (null === $handler) {
            throw new BusinessException("任务未注册：{$domain}/{$name}");
        }

        return $handler($params);
    }

    /** @return array<string,string> name => label */
    public static function options(string $domain): array
    {
        return self::$labels[$domain] ?? [];
    }

    /** 仅供测试：清空注册表 */
    public static function reset(): void
    {
        self::$handlers = [];
        self::$labels   = [];
    }
}
