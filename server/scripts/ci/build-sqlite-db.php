<?php

declare(strict_types=1);

/**
 * 从 database/schema.sql 生成一个临时 SQLite 测试库。
 *
 * CI 没有 MySQL 服务，PHPUnit 的单元测试只需要一个可事务回滚的库；
 * 这里把 MySQL 建表语句转换成 SQLite 可执行的形式，避免再维护一份 schema。
 *
 * 用法：
 *   php scripts/ci/build-sqlite-db.php
 *   DB_NAME=/tmp/movesay-ci.sqlite ./vendor/bin/phpunit -c phpunit.ci.xml
 */

$root = dirname(__DIR__, 2);
$source = $root . '/database/schema.sql';
$dbPath = getenv('CI_SQLITE_DB') ?: (getenv('DB_NAME') ?: '/tmp/movesay-ci.sqlite');

if (!is_file($source)) {
    fwrite(STDERR, "未找到 database/schema.sql\n");
    exit(1);
}

$lines = file($source, FILE_IGNORE_NEW_LINES);
if (false === $lines) {
    fwrite(STDERR, "读取 database/schema.sql 失败\n");
    exit(1);
}

$out = [];
foreach ($lines as $line) {
    $s = rtrim($line);

    if (preg_match('/^SET NAMES /i', $s)) {
        continue;
    }

    // MySQL 专有修饰：注释、字符集、排序规则、存储引擎、自增、无符号、更新时间
    $s = preg_replace("/COMMENT\\s*=\\s*'[^']*'/i", '', $s);
    $s = preg_replace("/COMMENT\\s+'[^']*'/i", '', $s);
    $s = preg_replace('/CHARACTER SET \\w+/i', '', $s);
    $s = preg_replace('/COLLATE\\s*=\\s*\\w+/i', '', $s);
    $s = preg_replace('/COLLATE \\w+/i', '', $s);
    $s = preg_replace('/ENGINE=\\w+/i', '', $s);
    $s = preg_replace('/DEFAULT CHARSET=\\w+/i', '', $s);
    $s = preg_replace('/CHARSET=\\w+/i', '', $s);
    $s = preg_replace('/AUTO_INCREMENT=\\d+/i', '', $s);
    $s = preg_replace('/\\bAUTO_INCREMENT\\b/i', '', $s);
    $s = preg_replace('/\\bunsigned\\b/i', '', $s);
    $s = preg_replace('/ON UPDATE CURRENT_TIMESTAMP/i', '', $s);
    $s = preg_replace('/USING BTREE/i', '', $s);

    // SQLite 不接受 `_utf8mb4'...'` 这种 MySQL 字符集字面量
    $s = str_replace("_utf8mb4'", "'", $s);

    // UNIQUE KEY -> UNIQUE；普通 KEY 只是索引，测试库可以省略
    $s = preg_replace('/UNIQUE KEY\\s+`[^`]+`\\s*/i', 'UNIQUE ', $s);
    if (preg_match('/^\\s*KEY\\s+`/i', $s)) {
        continue;
    }

    // id 自增主键改写成 SQLite 的 INTEGER PRIMARY KEY AUTOINCREMENT
    $s = preg_replace(
        '/`id`\\s+int\\s+NOT NULL\\s*,/i',
        '`id` INTEGER PRIMARY KEY AUTOINCREMENT,',
        $s
    );
    if (preg_match('/^\\s*PRIMARY KEY \\(`id`\\)/i', $s)) {
        continue;
    }

    $s = preg_replace('/[ \\t]+/', ' ', $s);
    if ('' !== trim($s)) {
        $out[] = $s;
    }
}

$sql = implode("\n", $out);
$sql = preg_replace('/,\\s*\\n\\s*\\)/', "\n)", $sql);
$sql = preg_replace('/,\\s*\\)/', ')', $sql);

if (is_file($dbPath)) {
    unlink($dbPath);
}

try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec($sql);

    $count = (int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table'")->fetchColumn();
    fwrite(STDOUT, "SQLite 测试库已生成：{$dbPath}（{$count} 张表）\n");
} catch (Throwable $e) {
    fwrite(STDERR, "生成 SQLite 测试库失败：{$e->getMessage()}\n");
    exit(1);
}
