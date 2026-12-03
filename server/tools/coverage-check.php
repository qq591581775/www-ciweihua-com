<?php

declare(strict_types=1);

/**
 * 单元测试覆盖率阈值检查
 *
 * 解析 PHPUnit 生成的 Clover XML 报告，行覆盖率低于阈值时以非零码退出。
 *
 * 用法：php tools/coverage-check.php [clover.xml 路径] [最低行覆盖率百分比]
 */

$cloverFile = $argv[1] ?? __DIR__ . '/../tests/coverage/clover.xml';
$minLineCoverage = (float)($argv[2] ?? 50);

if (!is_file($cloverFile)) {
    fwrite(STDERR, "[coverage] 未找到 Clover 报告：{$cloverFile}\n");
    fwrite(STDERR, "[coverage] 请先运行 composer test:coverage 生成报告\n");
    exit(2);
}

$xml = simplexml_load_file($cloverFile);
if ($xml === false) {
    fwrite(STDERR, "[coverage] Clover 报告解析失败：{$cloverFile}\n");
    exit(2);
}

// Clover 根节点 <coverage><project><metrics> 携带全量统计
$metrics = $xml->project->metrics ?? null;
if ($metrics === null) {
    fwrite(STDERR, "[coverage] Clover 报告缺少 metrics 节点\n");
    exit(2);
}

$statements = (int)$metrics['statements'];
$coveredStatements = (int)$metrics['coveredstatements'];

if ($statements === 0) {
    fwrite(STDERR, "[coverage] 报告中没有可执行行，请检查 phpunit.xml 的 <source> 配置\n");
    exit(2);
}

$lineCoverage = $coveredStatements / $statements * 100;
$status = $lineCoverage >= $minLineCoverage ? '通过' : '未达标';

printf(
    "[coverage] 行覆盖率 %.2f%%（%d/%d 行），阈值 %.2f%%，检查%s\n",
    $lineCoverage,
    $coveredStatements,
    $statements,
    $minLineCoverage,
    $status
);

exit($lineCoverage >= $minLineCoverage ? 0 : 1);
