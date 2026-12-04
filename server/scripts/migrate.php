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

// ---------- 6. 菜单地址改名 ----------
$pdo->exec("UPDATE `admin_menu` SET `url` = REPLACE(`url`, 'maint.cronTask', 'maint.cron') WHERE `url` LIKE '%maint.cronTask%'");
$pdo->exec("UPDATE `admin_menu` SET `url` = REPLACE(`url`, 'maint.queueTask', 'maint.queue') WHERE `url` LIKE '%maint.queueTask%'");
$pdo->exec("UPDATE `admin_menu` SET `url` = 'maint.queueStat/push' WHERE `url` = 'maint.queue/push'");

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

// 清理历史遗留的空菜单：早期脚本按单字符解析种子，插过一批 name/type/url 全空的行
$badMenu = $pdo->exec("DELETE FROM `admin_menu` WHERE `name` = '' AND `icon` = '' AND `url` = ''");
if ($badMenu) {
    $log[] = '清理空菜单 ' . $badMenu . ' 条';
}

// 菜单：id,pid,type,name,icon,url,sort,is_show
// 目录型菜单（如"设置""应用"）url 为空，不能拿 url 当唯一键，否则所有空 url 菜单会撞成同一条，
// 子菜单的父 id 就查不到、整批被跳过。这里 url 非空按 url 认，url 为空按 pid+name+type 认。
$menuTuples = seedTuples($schemaFile, 'admin_menu', "\((\d+),(\d+),'([^']*)','([^']*)','([^']*)','([^']*)',(\d+),(\d+),[^\n]*\);");
if ($menuTuples) {
    $rows = [];
    foreach ($menuTuples as $t) {
        $rows[] = [(int) $t[0], (int) $t[1], $t[2], $t[3], $t[4], $t[5], (int) $t[6], (int) $t[7]];
    }
    usort($rows, static fn ($a, $b) => $a[0] <=> $b[0]);

    $byUrl  = [];
    $byName = [];
    foreach ($pdo->query('SELECT `id`,`pid`,`type`,`name`,`url` FROM `admin_menu`') as $row) {
        $url = trim((string) $row['url']);
        if ('' !== $url) {
            $byUrl[$url] = (int) $row['id'];
        }
        $byName[(int) $row['pid'] . '|' . $row['name'] . '|' . $row['type']] = (int) $row['id'];
    }

    $map   = [];
    $ins   = $pdo->prepare('INSERT INTO `admin_menu` (`pid`,`type`,`name`,`icon`,`url`,`sort`,`is_show`,`create_time`,`update_time`) VALUES (?,?,?,?,?,?,?,NOW(),NOW())');
    $added = 0;
    // 多轮推进：父菜单可能由 seed 里更靠后的行创建，一轮插不完就再扫一轮，直到没有进展
    $pending = $rows;
    for ($round = 0; $round < 8 && $pending; ++$round) {
        $next = [];
        foreach ($pending as $item) {
            [$sid, $pid, $type, $name, $icon, $url, $sort, $show] = $item;
            $url     = (string) $url;
            $existId = '' !== $url
                ? (int) ($byUrl[$url] ?? 0)
                : (int) ($byName[$pid . '|' . $name . '|' . $type] ?? 0);
            if ($existId > 0) {
                $map[$sid] = $existId;
                continue;
            }
            if (0 !== $pid && !isset($map[$pid])) {
                $next[] = $item;
                continue;
            }
            $ins->execute([0 === $pid ? 0 : $map[$pid], $type, $name, $icon, $url, $sort, $show]);
            $map[$sid] = (int) $pdo->lastInsertId();
            if ('' !== $url) {
                $byUrl[$url] = $map[$sid];
            }
            $byName[$pid . '|' . $name . '|' . $type] = $map[$sid];
            ++$added;
        }
        if (count($next) === count($pending)) {
            break;
        }
        $pending = $next;
    }
    $log[] = '菜单同步：新增 ' . $added . ' 条，其余已存在';
}

// 配置项：group,name,value,type,title。按 group+name 判重，value 只作为首次默认值
$cfgTuples = seedTuples($schemaFile, 'sys_config', "\(\d+,'([a-zA-Z]+)','([a-z_]+)','((?:[^'\\\\]|\\\\.|'')*)','([a-z]+)','([^']*)',[^\n]*\);");
if ($cfgTuples) {
    $has  = $pdo->prepare('SELECT COUNT(*) FROM `sys_config` WHERE `group` = ? AND `name` = ?');
    $ins  = $pdo->prepare('INSERT INTO `sys_config` (`group`,`name`,`value`,`type`,`title`,`create_time`,`update_time`) VALUES (?,?,?,?,?,NOW(),NOW())');
    $added = 0;
    foreach ($cfgTuples as $t) {
        $has->execute([$t[0], $t[1]]);
        if ((int) $has->fetchColumn() > 0) {
            continue;
        }
        // schema.sql 里的转义还原成真实值：'' → '，\" → "，\' → '
        $value = str_replace(["''", '\\"', "\\'"], ["'", '"', "'"], $t[2]);
        $ins->execute([$t[0], $t[1], $value, $t[3], $t[4]]);
        ++$added;
    }
    $log[] = '配置项同步：新增 ' . $added . ' 项，已有项的值保持不变';
}

// ---------- 8. 默认管理员补齐菜单授权 ----------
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

echo $db . " 迁移完成\n  " . implode("\n  ", $log) . "\n";