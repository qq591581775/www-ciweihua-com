<?php

declare(strict_types=1);

namespace app\common\service\maint;

use Cron\CronExpression as CronParser;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * 五段 cron 表达式适配器.
 *
 * 解析、是否到点、下次执行时间统一交给 dragonmantank/cron-expression，
 * 本项目只保留静态调用入口与时间戳返回格式，避免自己维护 cron 语法解析。
 */
final class CronExpression
{
    private function __construct(private readonly CronParser $parser)
    {
    }

    /**
     * 解析 cron 表达式.
     *
     * @throws InvalidArgumentException
     */
    public static function parse(string $expression): self
    {
        $expression = trim($expression);
        if ('' === $expression) {
            throw new InvalidArgumentException('cron 表达式不能为空');
        }

        try {
            return new self(new CronParser($expression));
        } catch (\Throwable $e) {
            throw new InvalidArgumentException("cron 表达式无法解析：{$expression}", 0, $e);
        }
    }

    /**
     * 表达式是否合法.
     */
    public static function isValid(string $expression): bool
    {
        try {
            self::parse($expression);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * 指定时刻所在的分钟是否命中（秒被忽略）.
     */
    public static function isDue(string $expression, ?int $time = null): bool
    {
        $parser = self::parse($expression)->parser;
        $at     = self::at($time);

        return $parser->isDue($at, $at->getTimezone()->getName());
    }

    /**
     * 计算严格晚于 $time 的下一次执行时间戳.
     *
     * 表达式合法但永远不命中（如 2 月 31 日）时返回 null。
     */
    public static function next(string $expression, ?int $time = null, int $maxYears = 4): ?int
    {
        $parser = self::parse($expression)->parser;
        $at     = self::at($time);

        try {
            $next = $parser->getNextRunDate($at, 0, false, $at->getTimezone()->getName());

            return $next->getTimestamp();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * 未来若干次执行时间，后台展示用.
     *
     * @return array<int,int>
     */
    public static function nextRuns(string $expression, int $count = 5, ?int $time = null): array
    {
        $runs   = [];
        $cursor = ($time ?? time()) - 60;
        for ($i = 0; $i < max(0, $count); ++$i) {
            $next = self::next($expression, $cursor);
            if (null === $next) {
                break;
            }
            $runs[] = $next;
            $cursor = $next;
        }

        return $runs;
    }

    /**
     * 时间戳转应用时区的不可变时间对象.
     */
    private static function at(?int $time): DateTimeImmutable
    {
        $timezone = new DateTimeZone(date_default_timezone_get());

        return (new DateTimeImmutable('@' . ($time ?? time())))->setTimezone($timezone);
    }
}
