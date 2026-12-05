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

// ---------- 5.1 公众号表（仅 wx 站，schema 里没有就跳过） ----------
$schemaPath    = dirname(__DIR__) . '/database/schema.sql';
$schemaSqlText = is_file($schemaPath) ? (string) file_get_contents($schemaPath) : '';
if (str_contains($schemaSqlText, 'CREATE TABLE `wx_account`')) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `wx_account` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `name` varchar(80) NOT NULL DEFAULT '' COMMENT '公众号名称',
  `app_id` varchar(64) NOT NULL DEFAULT '' COMMENT 'AppID',
  `app_secret` varchar(255) NOT NULL DEFAULT '' COMMENT 'AppSecret',
  `token` varchar(64) NOT NULL DEFAULT '' COMMENT '服务器配置Token',
  `aes_key` varchar(64) NOT NULL DEFAULT '' COMMENT 'EncodingAESKey',
  `original_id` varchar(64) NOT NULL DEFAULT '' COMMENT '原始ID',
  `qr_code` varchar(255) NOT NULL DEFAULT '' COMMENT '二维码',
  `type` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '类型：1-服务号 2-订阅号',
  `expire_time` date DEFAULT NULL COMMENT '认证到期日',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_app_id` (`app_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='公众号配置'");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `wx_token` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `account_id` int unsigned NOT NULL DEFAULT '0' COMMENT '公众号配置ID',
  `access_token` varchar(512) NOT NULL DEFAULT '' COMMENT 'access_token',
  `expire_time` datetime DEFAULT NULL COMMENT '过期时间',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_account` (`account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='公众号令牌缓存'");

    $log[] = 'wx_account / wx_token 已就绪';
}

// ---------- 6. 菜单表结构：url 改存页面路径，接口权限拆到 perms ----------
// 老库的 url 存的是接口地址（admin.menu/lists），新语义下 url 是页面路径、perms 才是接口，
// 两者由第 7 段按 schema.sql 整表覆盖，这里只补列。
if (tbl($pdo, $db, 'admin_menu') && !col($pdo, $db, 'admin_menu', 'perms')) {
    $pdo->exec("ALTER TABLE `admin_menu` ADD COLUMN `perms` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '接口权限: 域.控制器/动作，仅用于鉴权与按钮权限' AFTER `url`");
    $log[] = 'admin_menu 增加 perms 列';
}

// 老名字残留一并纠正
$pdo->exec("UPDATE `admin_menu` SET `perms` = REPLACE(`perms`, 'maint.cronTask', 'maint.cron') WHERE `perms` LIKE '%maint.cronTask%'");
$pdo->exec("UPDATE `admin_menu` SET `perms` = REPLACE(`perms`, 'maint.queueTask', 'maint.queue') WHERE `perms` LIKE '%maint.queueTask%'");
$pdo->exec("UPDATE `admin_menu` SET `perms` = 'maint.queueStat/push' WHERE `perms` = 'maint.queue/push'");

// ---------- 7. 菜单与配置项按 schema.sql 对齐 ----------
// schema.sql 是菜单与配置项的唯一数据源：每次部署把库里缺的补上。
// 只补不改：已有的同名菜单不重排、已有配置项的 value 一律保留（各站配置值本来就不同）。
$schemaFile = dirname(__DIR__) . '/database/schema.sql';

/**
 * 从 schema.sql 提取 seed 行（只处理单行单组的 INSERT）
 *
 * @return array<int, array<int, string|int>>
 */
function seedTuples(string $schemaFile, string $table, string $pattern): array
{
    if (!is_file($schemaFile)) {
        return [];
    }
    $sql = (string) file_get_contents($schemaFile);
    if (!preg_match_all('/INSERT INTO `' . $table . '`[^V]*VALUES\s*' . $pattern . '/', $sql, $m, PREG_SET_ORDER)) {
        return [];
    }

    // 每行返回一组捕获值：$row[0]=第一个字段，$row[1]=第二个……不含整段匹配本身
    return array_map(static fn (array $row): array => array_slice($row, 1), $m);
}

// ---------- 7. 菜单按 schema 对齐 ----------
// 各站菜单要完全一致，所以按 schema 里的 id 直接 upsert：id 相同、字段相同，
// schema 里没有的多余菜单整条删掉（权限映射一并清理）。角色授权不在这里考虑，
// 默认管理员是 id=1 的超管，不走菜单授权。
$menuTuples = seedTuples($schemaFile, 'admin_menu', "\((\d+),(\d+),'([^']*)','([^']*)','([^']*)','([^']*)','([^']*)',(\d+),(\d+),[^\n]*\);");
if ($menuTuples) {
    $existIds = array_map('intval', $pdo->query('SELECT `id` FROM `admin_menu`')->fetchAll(PDO::FETCH_COLUMN));
    $existSet = array_flip($existIds);

    $upd = $pdo->prepare('UPDATE `admin_menu` SET `pid`=?,`type`=?,`name`=?,`icon`=?,`url`=?,`perms`=?,`sort`=?,`is_show`=?,`update_time`=NOW() WHERE `id`=?');
    $ins = $pdo->prepare('INSERT INTO `admin_menu` (`id`,`pid`,`type`,`name`,`icon`,`url`,`perms`,`sort`,`is_show`,`create_time`,`update_time`) VALUES (?,?,?,?,?,?,?,?,?,NOW(),NOW())');

    $keepIds = [];
    $added   = 0;
    $updated = 0;
    foreach ($menuTuples as $t) {
        $id   = (int) $t[0];
        $pid  = (int) $t[1];
        $type = $t[2];
        $name = $t[3];
        $icon = $t[4];
        $url   = $t[5];
        $perms = $t[6];
        $sort  = (int) $t[7];
        $show  = (int) $t[8];
        $keepIds[] = $id;
        if (isset($existSet[$id])) {
            $upd->execute([$pid, $type, $name, $icon, $url, $perms, $sort, $show, $id]);
            ++$updated;
        } else {
            $ins->execute([$id, $pid, $type, $name, $icon, $url, $perms, $sort, $show]);
            ++$added;
        }
    }

    $extra = array_values(array_diff($existIds, $keepIds));
    if ($extra) {
        $in = implode(',', array_map('intval', $extra));
        $pdo->exec('DELETE FROM `admin_menu_map` WHERE `menu_id` IN (' . $in . ')');
        $pdo->exec('DELETE FROM `admin_menu` WHERE `id` IN (' . $in . ')');
    }

    $log[] = '菜单对齐：新增 ' . $added . ' 条，更新 ' . $updated . ' 条，删除多余 ' . count($extra) . ' 条';
}

// ---------- 7.1 系统配置对齐 ----------
// 配置项同样按 schema 重建：id 从 1 连续编号、顺序一致，schema 之外的旧配置直接清掉；
// 已经存在的项保留本站自己的 value（各站的值本来就不该相同）。
$cfgTuples = seedTuples($schemaFile, 'sys_config', "\(\d+,'([a-zA-Z]+)','([a-z_]+)','((?:[^'\\\\]|\\\\.|'')*)','([a-z]+)','([^']*)',[^\n]*\);");
if ($cfgTuples) {
    $oldValues = [];
    foreach ($pdo->query('SELECT `group`,`name`,`value` FROM `sys_config`') as $row) {
        $oldValues[$row['group'] . '|' . $row['name']] = $row['value'];
    }

    $pdo->exec('DELETE FROM `sys_config`');
    $ins   = $pdo->prepare('INSERT INTO `sys_config` (`id`,`group`,`name`,`value`,`type`,`title`,`create_time`,`update_time`) VALUES (?,?,?,?,?,?,NOW(),NOW())');
    $seq   = 0;
    $kept  = 0;
    foreach ($cfgTuples as $t) {
        ++$seq;
        $key   = $t[0] . '|' . $t[1];
        $value = array_key_exists($key, $oldValues)
            ? $oldValues[$key]
            : str_replace(["''", '\\"', "\\'"], ["'", '"', "'"], $t[2]);
        if (array_key_exists($key, $oldValues)) {
            ++$kept;
        }
        $ins->execute([$seq, $t[0], $t[1], $value, $t[3], $t[4]]);
    }
    $log[] = '配置对齐：共 ' . $seq . ' 项，沿用本站已有值 ' . $kept . ' 项';
}

// ---------- 8. 默认管理员固定为 id=1 ----------
// 超管判定就是 admin_id === 1，且各站菜单 id 要对齐，所以默认管理员必须是 1。
$adminRow = $pdo->query("SELECT `id` FROM `admin` WHERE `username` = 'admin' LIMIT 1")->fetch();
if ($adminRow) {
    $curAdminId = (int) $adminRow['id'];
    if (1 !== $curAdminId) {
        // id=1 被别的账号占着就先挪到末尾，避免直接覆盖别人
        $occupied = (int) $pdo->query('SELECT COUNT(*) FROM `admin` WHERE `id` = 1')->fetchColumn();
        if ($occupied > 0) {
            $maxId = (int) $pdo->query('SELECT COALESCE(MAX(`id`), 0) FROM `admin`')->fetchColumn();
            $moveTo = $maxId + 1;
            $pdo->exec('UPDATE `admin` SET `id` = ' . $moveTo . ' WHERE `id` = 1');
            $pdo->exec('UPDATE `admin_token` SET `admin_id` = ' . $moveTo . ' WHERE `admin_id` = 1');
            foreach (['admin_role_map', 'admin_log'] as $tbl) {
                $pdo->exec('UPDATE `' . $tbl . '` SET `admin_id` = ' . $moveTo . ' WHERE `admin_id` = 1');
            }
        }

        // 迁到 1 之前先清掉 1 的登录态与角色绑定，避免主键冲突
        $pdo->exec('DELETE FROM `admin_token` WHERE `admin_id` IN (1, ' . $curAdminId . ')');
        $pdo->exec('DELETE FROM `admin_role_map` WHERE `admin_id` = 1');
        $pdo->exec('UPDATE `admin` SET `id` = 1 WHERE `id` = ' . $curAdminId);
        $pdo->exec('UPDATE `admin_role_map` SET `admin_id` = 1 WHERE `admin_id` = ' . $curAdminId);
        $pdo->exec('UPDATE `admin_log` SET `admin_id` = 1 WHERE `admin_id` = ' . $curAdminId);
        $log[] = '默认管理员 admin 已从 id=' . $curAdminId . ' 调整为 id=1（超级管理员）';
        $curAdminId = 1;
    }

    // 没有任何角色时挂到第一个可用角色，保证菜单能正常下发
    $hasRole = (int) $pdo->query('SELECT COUNT(*) FROM `admin_role_map` WHERE `admin_id` = 1')->fetchColumn();
    if (0 === $hasRole) {
        $firstRole = (int) $pdo->query('SELECT `id` FROM `admin_role` ORDER BY `id` ASC LIMIT 1')->fetchColumn();
        if ($firstRole > 0) {
            $pdo->exec('INSERT IGNORE INTO `admin_role_map` (`admin_id`, `role_id`) VALUES (1, ' . $firstRole . ')');
            $log[] = '默认管理员已绑定角色 id=' . $firstRole;
        }
    }
}

// ---------- 9. 默认管理员补齐菜单授权 ----------
$defaultAdminId = (int) $pdo->query("SELECT `id` FROM `admin` WHERE `username` = 'admin' LIMIT 1")->fetchColumn();
if ($defaultAdminId > 0) {
    $stmt = $pdo->prepare("INSERT IGNORE INTO `admin_menu_map` (`role_id`, `menu_id`)
        SELECT DISTINCT `rm`.`role_id`, `m`.`id`
        FROM `admin_role_map` `rm`
        CROSS JOIN `admin_menu` `m`
        WHERE `rm`.`admin_id` = ?");
    $stmt->execute([$defaultAdminId]);
    $log[] = '默认管理员 admin 菜单授权已补齐（新增 ' . $stmt->rowCount() . ' 条）';
}

// ---------- 10. admin 表去掉 nickname 列 ----------
if (tbl($pdo, $db, 'admin') && col($pdo, $db, 'admin', 'nickname')) {
    $pdo->exec('ALTER TABLE `admin` DROP COLUMN `nickname`');
    $log[] = 'admin.nickname 已删除（显示名统一用 username）';
}

// ---------- 11. admin_token / admin_log 增加 username 快照 ----------
// 令牌表与日志表原先靠 admin_id 关联 admin 表取用户名，管理员一旦被删除，
// 历史记录就只剩一个孤立的 id。这里落一份写入时的用户名快照，删除管理员不影响可读性。
foreach (['admin_token', 'admin_log'] as $snapshotTable) {
    if (!tbl($pdo, $db, $snapshotTable) || col($pdo, $db, $snapshotTable, 'username')) {
        continue;
    }
    $pdo->exec("ALTER TABLE `{$snapshotTable}` ADD COLUMN `username` varchar(32) NOT NULL DEFAULT '' COMMENT '管理员用户名快照：管理员被删除后仍保留' AFTER `admin_id`");
    $log[] = $snapshotTable . '.username 已新增（管理员用户名快照）';
}

// 历史行回填：按 admin_id 从 admin 表补一次；管理员已被删掉的留空，不影响主流程
if (tbl($pdo, $db, 'admin')) {
    foreach (['admin_token', 'admin_log'] as $snapshotTable) {
        if (!col($pdo, $db, $snapshotTable, 'username')) {
            continue;
        }
        $filled = $pdo->exec("UPDATE `{$snapshotTable}` `t`
            JOIN `admin` `a` ON `a`.`id` = `t`.`admin_id`
            SET `t`.`username` = `a`.`username`
            WHERE `t`.`username` = '' AND `t`.`admin_id` > 0");
        if ($filled > 0) {
            $log[] = $snapshotTable . '.username 历史数据回填 ' . $filled . ' 行';
        }
    }
}

// ---------- 12. cms_category 增加 icon 列 ----------
// 栏目图标（emoji 或图标名），需按栏目展示图形标识的站点使用；留空不影响渲染。
if (tbl($pdo, $db, 'cms_category') && !col($pdo, $db, 'cms_category', 'icon')) {
    $pdo->exec("ALTER TABLE `cms_category` ADD COLUMN `icon` varchar(32) NOT NULL DEFAULT '' COMMENT '分类图标(emoji 或图标名)' AFTER `name`");
    $log[] = 'cms_category.icon 已新增（分类图标）';
}

echo $db . " 迁移完成\n  " . implode("\n  ", $log) . "\n";

