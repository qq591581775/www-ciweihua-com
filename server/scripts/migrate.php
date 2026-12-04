<?php
/**
 * 站点数据库迁移（幂等，可重复执行）
 *
 * 由 scripts/deploy.sh 在每次部署后调用，也可以手动跑：
 *   php server/scripts/migrate.php
 *   php server/scripts/migrate.php /path/to/.env
 *
 * 只做「补」的动作：缺列补列、旧列搬迁后删除、旧表改名、缺表建表、缺菜单补菜单。
 */

$envFile = $argv[1] ?? dirname(__DIR__) . '/.env';
if (!is_file($envFile)) {
    fwrite(STDERR, "env 文件不存在: {$envFile}\n");
    exit(1);
}

$cfg = [];
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    if ('' === $line || str_starts_with($line, '#') || !str_contains($line, '=')) {
        continue;
    }
    [$k, $v] = explode('=', $line, 2);
    $cfg[trim($k)] = trim(trim($v), '"\'');
}

$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $cfg['DB_HOST'] ?? '127.0.0.1', $cfg['DB_PORT'] ?? '3306', $cfg['DB_NAME'] ?? '');
$pdo = new PDO($dsn, $cfg['DB_USER'] ?? '', $cfg['DB_PASS'] ?? '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$db = $cfg['DB_NAME'];

$log = [];

function tbl(PDO $pdo, string $db, string $t): bool
{
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=? AND table_name=?');
    $s->execute([$db, $t]);

    return (int) $s->fetchColumn() > 0;
}

function col(PDO $pdo, string $db, string $t, string $c): bool
{
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=? AND table_name=? AND column_name=?');
    $s->execute([$db, $t, $c]);

    return (int) $s->fetchColumn() > 0;
}

// ---------- 1. cms_content 主键改为 id ----------
if (tbl($pdo, $db, 'cms_content')) {
    if (!col($pdo, $db, 'cms_content', 'id') && col($pdo, $db, 'cms_content', 'article_id')) {
        $pdo->exec('ALTER TABLE `cms_content` CHANGE `article_id` `id` INT UNSIGNED NOT NULL AUTO_INCREMENT');
        $log[] = 'cms_content.article_id → id';
    } elseif (!col($pdo, $db, 'cms_content', 'id')) {
        $pdo->exec('ALTER TABLE `cms_content` ADD COLUMN `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST');
        $log[] = 'cms_content 补 id 主键';
    }
    if (!col($pdo, $db, 'cms_content', 'create_time')) {
        $pdo->exec("ALTER TABLE `cms_content` ADD COLUMN `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
        $pdo->exec("ALTER TABLE `cms_content` ADD COLUMN `update_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
        $log[] = 'cms_content 补时间列';
    }
}

// ---------- 2. cms_article 增加 content_id 并搬迁正文 ----------
if (tbl($pdo, $db, 'cms_article')) {
    if (!col($pdo, $db, 'cms_article', 'content_id')) {
        $pdo->exec("ALTER TABLE `cms_article` ADD COLUMN `content_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '正文ID(cms_content.id)' AFTER `description`");
        $log[] = 'cms_article 增加 content_id';
    }
    if (col($pdo, $db, 'cms_article', 'content')) {
        $rows = $pdo->query("SELECT id, content FROM cms_article WHERE content IS NOT NULL AND content <> ''")->fetchAll(PDO::FETCH_ASSOC);
        $ins  = $pdo->prepare('INSERT INTO cms_content (content) VALUES (?)');
        $upd  = $pdo->prepare('UPDATE cms_article SET content_id = ? WHERE id = ?');
        foreach ($rows as $row) {
            $ins->execute([$row['content']]);
            $upd->execute([(int) $pdo->lastInsertId(), (int) $row['id']]);
        }
        $pdo->exec('ALTER TABLE `cms_article` DROP COLUMN `content`');
        $log[] = 'cms_article 正文搬迁 ' . count($rows) . ' 条并删除 content 列';
    }
}

// ---------- 3. cms_category 正文列改 content_id ----------
if (tbl($pdo, $db, 'cms_category')) {
    if (!col($pdo, $db, 'cms_category', 'content_id')) {
        $pdo->exec("ALTER TABLE `cms_category` ADD COLUMN `content_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '单页/协议正文ID(cms_content.id)'");
        $log[] = 'cms_category 增加 content_id';
    }
    if (col($pdo, $db, 'cms_category', 'content')) {
        $rows = $pdo->query("SELECT id, content FROM cms_category WHERE content IS NOT NULL AND content <> ''")->fetchAll(PDO::FETCH_ASSOC);
        $ins  = $pdo->prepare('INSERT INTO cms_content (content) VALUES (?)');
        $upd  = $pdo->prepare('UPDATE cms_category SET content_id = ? WHERE id = ?');
        foreach ($rows as $row) {
            $ins->execute([$row['content']]);
            $upd->execute([(int) $pdo->lastInsertId(), (int) $row['id']]);
        }
        $pdo->exec('ALTER TABLE `cms_category` DROP COLUMN `content`');
        $log[] = 'cms_category 正文搬迁 ' . count($rows) . ' 条并删除 content 列';
    }
}

// ---------- 4. maint 表改名 ----------
foreach ([['maint_cron_task', 'maint_cron'], ['maint_queue_task', 'maint_queue']] as [$old, $new]) {
    if (tbl($pdo, $db, $old) && !tbl($pdo, $db, $new)) {
        $pdo->exec("RENAME TABLE `{$old}` TO `{$new}`");
        $log[] = "{$old} → {$new}";
    }
}

// ---------- 5. 新建系统表 ----------
$pdo->exec("CREATE TABLE IF NOT EXISTS `sys_city` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `pid` int unsigned NOT NULL DEFAULT '0' COMMENT '上级行政区ID',
  `name` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '名称',
  `code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '行政区划代码',
  `level` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '层级：1-省 2-市 3-区县 4-街道',
  `is_hot` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否热门',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_pid` (`pid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='行政区划'");

$pdo->exec("CREATE TABLE IF NOT EXISTS `sys_notice` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `scene` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '场景标识',
  `name` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '场景名称',
  `channels` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'site' COMMENT '发送方式(site,mail,sms,dingtalk)',
  `receivers` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '接收人',
  `template` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT '内容模板',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态',
  `remark` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '备注',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_scene` (`scene`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='系统通知配置'");

$pdo->exec("CREATE TABLE IF NOT EXISTS `sys_notice_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `notice_id` int unsigned NOT NULL DEFAULT '0' COMMENT '通知配置ID',
  `scene` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '场景标识',
  `channel` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'site' COMMENT '发送方式',
  `receiver` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '接收人',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '标题',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT '内容',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态：0-待发送 1-成功 2-失败',
  `error` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '失败原因',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_scene` (`scene`),
  KEY `idx_channel` (`channel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='系统通知记录'");
$log[] = 'sys_city / sys_notice / sys_notice_log 已就绪';

// ---------- 6. 菜单地址改名 + 新菜单 ----------
$pdo->exec("UPDATE `admin_menu` SET `url` = REPLACE(`url`, 'maint.cronTask', 'maint.cron') WHERE `url` LIKE '%maint.cronTask%'");
$pdo->exec("UPDATE `admin_menu` SET `url` = REPLACE(`url`, 'maint.queueTask', 'maint.queue') WHERE `url` LIKE '%maint.queueTask%'");
$pdo->exec("UPDATE `admin_menu` SET `url` = 'maint.queueStat/push' WHERE `url` = 'maint.queue/push'");

$menus = [
    [152, 104, 'C', '行政区管理', '', 'sys.city/lists', 0, 1],
    [153, 152, 'A', '新增', '', 'sys.city/add', 0, 0],
    [154, 152, 'A', '编辑', '', 'sys.city/edit', 0, 0],
    [155, 152, 'A', '删除', '', 'sys.city/delete', 0, 0],
    [156, 104, 'C', '通知配置', '', 'sys.notice/lists', 0, 1],
    [157, 156, 'A', '新增', '', 'sys.notice/add', 0, 0],
    [158, 156, 'A', '编辑', '', 'sys.notice/edit', 0, 0],
    [159, 156, 'A', '删除', '', 'sys.notice/delete', 0, 0],
    [160, 156, 'A', '发送测试', '', 'sys.notice/sendTest', 0, 0],
    [161, 104, 'C', '通知记录', '', 'sys.noticeLog/lists', 0, 1],
];
$insMenu = $pdo->prepare('INSERT INTO `admin_menu` (`id`,`pid`,`type`,`name`,`icon`,`url`,`sort`,`is_show`,`create_time`,`update_time`) VALUES (?,?,?,?,?,?,?,?,NOW(),NOW())');
$hasMenu = $pdo->prepare('SELECT COUNT(*) FROM `admin_menu` WHERE `id` = ?');
$hasUrl  = $pdo->prepare('SELECT COUNT(*) FROM `admin_menu` WHERE `url` = ?');
foreach ($menus as $m) {
    $hasMenu->execute([$m[0]]);
    $hasUrl->execute([$m[5]]);
    if ((int) $hasMenu->fetchColumn() > 0 || (int) $hasUrl->fetchColumn() > 0) {
        continue;
    }
    $insMenu->execute($m);
    $log[] = '菜单 + ' . $m[3] . ' (' . $m[5] . ')';
}

echo $db . " 迁移完成\n  " . implode("\n  ", $log) . "\n";