-- ============================================================================
-- Movesay 数据库初始化脚本（结构 + 初始数据）
--
-- 用法（空库）：mysql -uroot -p <库名> < database/schema.sql
--
-- 说明：
--   1. 本文件与线上库结构保持一致，由线上库导出生成；改表后请重新导出，不要手工拼字段
--   2. 只包含「装完必须存在」的数据：角色、菜单、菜单授权、站点配置、终端装修
--   3. 不包含管理员账号（后台账号在部署时单独创建）与任何业务数据
--   4. 导入目标是空库；中途失败先 DROP DATABASE 再重装
-- ============================================================================

SET NAMES utf8mb4;

CREATE TABLE `admin` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `avatar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '用户头像',
  `username` varchar(32) NOT NULL DEFAULT '' COMMENT '用户名',
  `mobile` varchar(11) NOT NULL DEFAULT '' COMMENT '手机号',
  `email` varchar(64) NOT NULL DEFAULT '' COMMENT '邮箱',
  `password` varchar(255) NOT NULL DEFAULT '' COMMENT '密码(bcrypt)',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0-禁用；1-启用',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '修改时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=309 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='管理员管理';
CREATE TABLE `admin_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '管理员ID',
  `username` varchar(32) NOT NULL DEFAULT '' COMMENT '管理员用户名快照：管理员被删除后仍保留',
  `action` varchar(64) NOT NULL DEFAULT '' COMMENT '操作名称',
  `url` varchar(600) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT '访问链接',
  `params` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT '请求参数JSON',
  `result` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT '返回结果JSON',
  `ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '请求IP',
  `terminal` varchar(16) NOT NULL DEFAULT 'admin' COMMENT '客户端终端: admin/pc/web/weapp/official/h5/ios/android',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=10073 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='管理员操作日志';
CREATE TABLE `admin_menu` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `pid` int unsigned NOT NULL DEFAULT '0' COMMENT '上级菜单',
  `type` char(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '权限类型: M=目录，C=菜单，A=按钮',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '菜单名称',
  `icon` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '菜单图标',
  `url` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '页面路径: 与前端路由、views 目录一一对应',
  `perms` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '接口权限: 域.控制器/动作，仅用于鉴权与按钮权限',
  `sort` smallint unsigned NOT NULL DEFAULT '0' COMMENT '菜单排序',
  `is_show` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否显示: 0=隐藏, 1=显示',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=169 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='管理员菜单';
CREATE TABLE `admin_menu_map` (
  `role_id` int unsigned NOT NULL DEFAULT '0' COMMENT '角色ID',
  `menu_id` int unsigned NOT NULL DEFAULT '0' COMMENT '菜单ID',
  PRIMARY KEY (`role_id`,`menu_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='管理员角色菜单关联';
CREATE TABLE `admin_role` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '名称',
  `desc` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '描述',
  `pid` int unsigned NOT NULL DEFAULT '0' COMMENT '上级角色ID',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0-禁用；1-启用',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=168 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='管理员角色';
CREATE TABLE `admin_role_map` (
  `admin_id` int NOT NULL DEFAULT '0' COMMENT '管理员id',
  `role_id` int NOT NULL DEFAULT '0' COMMENT '角色id',
  PRIMARY KEY (`admin_id`,`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='管理员角色关联';
CREATE TABLE `admin_token` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int unsigned NOT NULL COMMENT '用户id',
  `username` varchar(32) NOT NULL DEFAULT '' COMMENT '管理员用户名快照：管理员被删除后仍保留',
  `terminal` varchar(16) NOT NULL DEFAULT 'admin' COMMENT '客户端终端: admin/pc/web/weapp/official/h5/ios/android',
  `token` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT '令牌',
  `expire_time` datetime DEFAULT NULL COMMENT '到期时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `token` (`token`) USING BTREE COMMENT 'token是唯一的',
  KEY `admin_id_client` (`admin_id`,`terminal`)
) ENGINE=InnoDB AUTO_INCREMENT=275 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='管理员Token';
CREATE TABLE `cms_ad` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `position_id` int unsigned NOT NULL DEFAULT '0' COMMENT '广告位ID',
  `title` varchar(120) NOT NULL DEFAULT '' COMMENT '广告标题',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '广告图片',
  `link_url` varchar(255) NOT NULL DEFAULT '' COMMENT '跳转链接',
  `start_time` datetime DEFAULT NULL COMMENT '开始时间(NULL=立即)',
  `end_time` datetime DEFAULT NULL COMMENT '结束时间(NULL=永久)',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态: [1=显示 0=隐藏]',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_position` (`position_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='内容广告';
CREATE TABLE `cms_ad_position` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `name` varchar(60) NOT NULL DEFAULT '' COMMENT '广告位名称',
  `code` varchar(60) NOT NULL DEFAULT '' COMMENT '广告位标识',
  `width` int unsigned NOT NULL DEFAULT '0' COMMENT '建议宽度(px)',
  `height` int unsigned NOT NULL DEFAULT '0' COMMENT '建议高度(px)',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态: [1=显示 0=隐藏]',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='内容广告位';
CREATE TABLE `cms_content` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `content` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT '正文',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='通用内容正文';
CREATE TABLE `cms_article` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `cid` int unsigned NOT NULL DEFAULT '0' COMMENT '所属栏目ID',
  `user_id` int unsigned NOT NULL DEFAULT '0' COMMENT '投稿用户ID',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT '文章标题',
  `slug` varchar(160) DEFAULT NULL COMMENT '前台访问别名',
  `image` varchar(128) NOT NULL DEFAULT '' COMMENT '文章图片',
  `author` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '作者',
  `seo_title` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO标题',
  `seo_keywords` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO关键词',
  `seo_description` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO描述',
  `audit_status` tinyint NOT NULL DEFAULT '1' COMMENT '审核状态:0-待审核,1-已通过,2-已驳回',
  `audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
  `is_comment` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否允许评论: [1=是 0=否]',
  `publish_time` datetime DEFAULT NULL COMMENT '发布时间',
  `click_virtual` int unsigned NOT NULL DEFAULT '0' COMMENT '虚拟浏览量',
  `click_actual` int unsigned NOT NULL DEFAULT '0' COMMENT '实际浏览量',
  `is_show` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否显示:1-是.0-否',
  `content_id` int unsigned NOT NULL DEFAULT '0' COMMENT '正文ID(cms_content.id)',
  `description` varchar(255) NOT NULL DEFAULT '' COMMENT '文章简介',
  `link_url` varchar(255) NOT NULL DEFAULT '' COMMENT '跳转链接(非空时前台点开直接跳走)',
  `is_top` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否置顶: [1=是 0=否]',
  `is_recommend` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否推荐: [1=是 0=否]',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态: [1=显示 0=隐藏]',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_slug` (`slug`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=150 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='内容文章';
CREATE TABLE `cms_tag_map` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '关联id',
  `article_id` int unsigned NOT NULL DEFAULT '0' COMMENT '文章ID',
  `tag_id` int unsigned NOT NULL DEFAULT '0' COMMENT '标签ID',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_article_id` (`article_id`) USING BTREE,
  KEY `idx_tag_id` (`tag_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='内容文章标签关联';
CREATE TABLE `cms_category` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `pid` int unsigned NOT NULL DEFAULT '0' COMMENT '上级栏目ID:0=顶级',
  `name` varchar(90) NOT NULL DEFAULT '' COMMENT '分类名称',
  `icon` varchar(32) NOT NULL DEFAULT '' COMMENT '分类图标(emoji 或图标名)',
  `type` varchar(32) NOT NULL DEFAULT 'normal' COMMENT '栏目类型: normal=文章栏目 single=单页栏目 product=产品栏目 service=服务栏目 activity=活动栏目 case=案例栏目 agreement=协议页面 site=站点栏目 page=内容页面 video=视频栏目 link=链接栏目',
  `image` varchar(128) NOT NULL DEFAULT '' COMMENT '栏目图片',
  `desc` varchar(255) NOT NULL DEFAULT '' COMMENT '栏目描述',
  `url` varchar(255) NOT NULL DEFAULT '' COMMENT '外部链接',
  `content_id` int unsigned NOT NULL DEFAULT '0' COMMENT '单页/协议正文ID(cms_content.id),栏目类型为单页或协议时生效',
  `seo_title` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO标题',
  `seo_keywords` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO关键词',
  `seo_description` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO描述',
  `is_show` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否显示:1-是;0-否',
  `description` varchar(255) NOT NULL DEFAULT '' COMMENT '栏目描述',
  `link_url` varchar(255) NOT NULL DEFAULT '' COMMENT '链接地址(栏目类型为链接栏目时生效)',
  `slug` varchar(64) DEFAULT NULL COMMENT '协议别名(栏目类型为协议时生效)',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态: [1=显示 0=隐藏]',
  `is_nav` tinyint(1) NOT NULL DEFAULT '1' COMMENT '头部菜单显示:1-是;0-否',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=228 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='内容文章分类';
CREATE TABLE `cms_comment` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `article_id` int unsigned NOT NULL DEFAULT '0' COMMENT '文章ID',
  `pid` int unsigned NOT NULL DEFAULT '0' COMMENT '上级评论ID:0=直接评文章',
  `user_id` int unsigned NOT NULL DEFAULT '0' COMMENT '评论用户ID',
  `nickname` varchar(60) NOT NULL DEFAULT '' COMMENT '评论人昵称',
  `email` varchar(90) NOT NULL DEFAULT '' COMMENT '评论人邮箱',
  `mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '评论人手机号',
  `content` varchar(1000) NOT NULL DEFAULT '' COMMENT '评论内容',
  `ip` varchar(45) NOT NULL DEFAULT '' COMMENT '评论IP',
  `audit_status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '审核状态: [0=待审核 1=已通过 2=已驳回]',
  `audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
  `is_show` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否显示:1-是,0-否',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_article_id` (`article_id`) USING BTREE,
  KEY `idx_pid` (`pid`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='内容评论';
CREATE TABLE `cms_link` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `name` varchar(60) NOT NULL DEFAULT '' COMMENT '站点名称',
  `url` varchar(255) NOT NULL DEFAULT '' COMMENT '站点链接',
  `logo` varchar(255) NOT NULL DEFAULT '' COMMENT '站点Logo',
  `group_name` varchar(30) NOT NULL DEFAULT '' COMMENT '分组名称',
  `description` varchar(255) NOT NULL DEFAULT '' COMMENT '站点描述',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态: [1=显示 0=隐藏]',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_group` (`group_name`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='内容友情链接';
CREATE TABLE `cms_tag` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `name` varchar(60) NOT NULL DEFAULT '' COMMENT '标签名称',
  `is_show` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否显示:1-是,0-否',
  `is_inline` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '自动内联: [1=开启 0=关闭]',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态: [1=显示 0=隐藏]',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='内容标签';
CREATE TABLE `maint_cron_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `task_id` int unsigned NOT NULL DEFAULT '0' COMMENT '任务ID',
  `output` text COMMENT '执行输出',
  `duration` int unsigned NOT NULL DEFAULT '0' COMMENT '耗时(毫秒)',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态:1-成功 2-失败',
  `create_time` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_task` (`task_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='计划任务执行日志表';
CREATE TABLE `maint_cron` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '任务ID',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '任务名称',
  `handler` varchar(64) NOT NULL DEFAULT '' COMMENT '处理器标识',
  `params` text COMMENT '参数(JSON)',
  `cron` varchar(64) NOT NULL DEFAULT '*/5 * * * *' COMMENT 'Cron 表达式',
  `last_run_at` int unsigned NOT NULL DEFAULT '0' COMMENT '上次执行时间',
  `next_run_at` int unsigned NOT NULL DEFAULT '0' COMMENT '下次执行时间',
  `last_status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '上次结果:0-未执行 1-成功 2-失败',
  `last_error` varchar(500) NOT NULL DEFAULT '' COMMENT '上次错误',
  `run_count` int unsigned NOT NULL DEFAULT '0' COMMENT '累计执行次数',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态:0-停用 1-启用',
  `create_time` int unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
  `update_time` int unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_status_next` (`status`,`next_run_at`),
  KEY `idx_handler` (`handler`)
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='计划任务';
CREATE TABLE `maint_queue_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `task_id` bigint unsigned NOT NULL DEFAULT '0' COMMENT '任务ID',
  `queue` varchar(64) NOT NULL DEFAULT '' COMMENT '队列名',
  `message` varchar(500) NOT NULL DEFAULT '' COMMENT '日志信息',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态:0-入队 1-开始 2-成功 3-失败',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_task` (`task_id`),
  KEY `idx_queue` (`queue`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='消息队列执行日志表';
CREATE TABLE `maint_queue` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '任务ID',
  `queue` varchar(64) NOT NULL DEFAULT '' COMMENT '队列名',
  `payload` text COMMENT '任务负载(JSON)',
  `retry_count` int NOT NULL DEFAULT '0' COMMENT '重试次数',
  `max_retry` int NOT NULL DEFAULT '3' COMMENT '最大重试次数',
  `available_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '可执行时间(延迟队列)',
  `error` varchar(255) NOT NULL DEFAULT '' COMMENT '最后一次错误',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态:0-待处理 1-处理中 2-成功 3-失败',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_queue_status` (`queue`,`status`),
  KEY `idx_available` (`available_at`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='消息队列任务';
CREATE TABLE `sys_bot_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `channel` varchar(32) NOT NULL DEFAULT '' COMMENT '机器人平台',
  `terminal` varchar(16) NOT NULL DEFAULT 'admin' COMMENT '客户端终端: admin/pc/web/weapp/official/h5/ios/android',
  `type` varchar(16) NOT NULL DEFAULT 'text' COMMENT '消息类型',
  `title` varchar(255) NOT NULL DEFAULT '' COMMENT '标题',
  `content` text COMMENT '内容',
  `result` varchar(500) NOT NULL DEFAULT '' COMMENT '通道响应',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态:0-失败 1-成功',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_terminal` (`terminal`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='机器人发送日志表';
CREATE TABLE `sys_city` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `pid` int unsigned NOT NULL DEFAULT '0' COMMENT '上级行政区ID:0=省级',
  `name` varchar(60) NOT NULL DEFAULT '' COMMENT '名称',
  `code` varchar(20) NOT NULL DEFAULT '' COMMENT '行政区划代码',
  `level` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '层级:1-省 2-市 3-区县 4-街道',
  `is_hot` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否热门:1-是 0-否',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态:1-显示 0-隐藏',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_pid` (`pid`),
  KEY `idx_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='行政区划';
CREATE TABLE `sys_notice` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `scene` varchar(64) NOT NULL DEFAULT '' COMMENT '场景标识',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '场景名称',
  `channels` varchar(100) NOT NULL DEFAULT '' COMMENT '发送方式:site,mail,sms,dingtalk 逗号分隔',
  `receivers` varchar(500) NOT NULL DEFAULT '' COMMENT '接收人:手机号/邮箱/管理员ID,逗号分隔',
  `template` text COMMENT '内容模板,支持 {变量}',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态:1-启用 0-停用',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_scene` (`scene`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='系统通知场景配置';
CREATE TABLE `sys_notice_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `notice_id` int unsigned NOT NULL DEFAULT '0' COMMENT '通知配置ID',
  `scene` varchar(64) NOT NULL DEFAULT '' COMMENT '场景标识',
  `channel` varchar(16) NOT NULL DEFAULT '' COMMENT '发送方式:site/mail/sms/dingtalk',
  `receiver` varchar(255) NOT NULL DEFAULT '' COMMENT '接收人',
  `title` varchar(255) NOT NULL DEFAULT '' COMMENT '标题',
  `content` text COMMENT '内容',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态:0-待发送 1-成功 2-失败',
  `error` varchar(500) NOT NULL DEFAULT '' COMMENT '失败原因',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_scene` (`scene`),
  KEY `idx_status` (`status`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='系统通知发送记录';
CREATE TABLE `sys_config` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `group` varchar(64) NOT NULL DEFAULT '' COMMENT '配置分组标识(如 storage/website/sms)',
  `name` varchar(64) NOT NULL DEFAULT '' COMMENT '配置名称',
  `value` text NOT NULL COMMENT '配置值',
  `type` varchar(20) NOT NULL DEFAULT 'text' COMMENT '值类型(text/file/html/int/array/json/bool)',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '配置标题',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_group_name` (`group`,`name`)
) ENGINE=InnoDB AUTO_INCREMENT=165 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='系统配置';
CREATE TABLE `sys_file` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `cid` int unsigned NOT NULL DEFAULT '0' COMMENT '类目ID',
  `source_id` int unsigned NOT NULL DEFAULT '0' COMMENT '上传者id',
  `source` tinyint(1) NOT NULL DEFAULT '0' COMMENT '来源类型[0-后台,1-用户]',
  `type` tinyint unsigned NOT NULL DEFAULT '10' COMMENT '类型[10=图片, 20=视频]',
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '文件名称',
  `uri` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT '文件路径',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='系统文件';
CREATE TABLE `sys_file_cate` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `pid` int unsigned NOT NULL DEFAULT '0' COMMENT '父级ID',
  `type` tinyint unsigned NOT NULL DEFAULT '10' COMMENT '类型[10=图片，20=视频，30=文件]',
  `name` varchar(32) NOT NULL DEFAULT '' COMMENT '分类名称',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='系统文件分类';
CREATE TABLE `sys_mail_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `email` varchar(100) NOT NULL DEFAULT '' COMMENT '收件邮箱',
  `scene` varchar(32) NOT NULL DEFAULT '' COMMENT '业务场景',
  `subject` varchar(255) NOT NULL DEFAULT '' COMMENT '邮件主题',
  `content` varchar(500) NOT NULL DEFAULT '' COMMENT '正文摘要',
  `driver` varchar(20) NOT NULL DEFAULT '' COMMENT '通道标识',
  `result` varchar(500) NOT NULL DEFAULT '' COMMENT '通道返回',
  `ip` varchar(45) NOT NULL DEFAULT '' COMMENT '请求IP',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态:1-成功 0-失败',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`),
  KEY `idx_scene` (`scene`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='邮件发送日志表';
CREATE TABLE `sys_sms_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `mobile` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '手机号',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT '发送内容（含验证码，仅调试与排查用）',
  `code` varchar(32) NOT NULL DEFAULT '' COMMENT '发送关键字（注册、找回密码）',
  `results` text NOT NULL DEFAULT (_utf8mb4'') COMMENT '短信结果',
  `scene` varchar(32) NOT NULL DEFAULT '' COMMENT '业务场景',
  `template_id` varchar(64) NOT NULL DEFAULT '' COMMENT '通道模板ID',
  `params` text COMMENT '模板参数JSON',
  `driver` varchar(16) NOT NULL DEFAULT '' COMMENT '通道标识:log-调试 aliyun-阿里云 tencent-腾讯云',
  `result` varchar(500) NOT NULL DEFAULT '' COMMENT '通道返回',
  `ip` varchar(64) NOT NULL DEFAULT '' COMMENT '请求IP',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '发送状态:0-失败 1-成功',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='系统短信记录';
CREATE TABLE `user` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `sn` varchar(16) NOT NULL DEFAULT '' COMMENT '编号',
  `username` varchar(32) NOT NULL DEFAULT '' COMMENT '用户名',
  `nickname` varchar(32) NOT NULL DEFAULT '' COMMENT '昵称',
  `avatar` varchar(255) NOT NULL DEFAULT '' COMMENT '头像',
  `password` varchar(255) NOT NULL DEFAULT '',
  `mobile` varchar(32) DEFAULT NULL,
  `email` varchar(64) DEFAULT NULL,
  `terminal` varchar(16) NOT NULL DEFAULT 'web' COMMENT '注册终端: admin/pc/web/weapp/official/h5/ios/android',
  `group_id` int unsigned NOT NULL DEFAULT '1' COMMENT '用户分组ID(关联user_group.id)',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态 0=禁用 1=正常',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `sn` (`sn`) USING BTREE COMMENT '编号唯一',
  UNIQUE KEY `username` (`username`) USING BTREE COMMENT '用户名唯一',
  UNIQUE KEY `nickname` (`nickname`) COMMENT '昵称唯一',
  UNIQUE KEY `mobile` (`mobile`) COMMENT '手机号唯一',
  UNIQUE KEY `email` (`email`) COMMENT '邮箱唯一',
  KEY `idx_group_id` (`group_id`),
  KEY `idx_create_time` (`create_time`),
  KEY `idx_terminal` (`terminal`)
) ENGINE=InnoDB AUTO_INCREMENT=126718 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户管理';
CREATE TABLE `user_address` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `user_id` int unsigned NOT NULL DEFAULT '0' COMMENT '用户ID（关联user.id）',
  `name` varchar(32) NOT NULL DEFAULT '' COMMENT '收货人姓名',
  `province` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '省份',
  `city` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '城市',
  `district` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '区县',
  `detail` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '详细地址',
  `is_default` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否默认地址: 1=是, 0=否',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `consignee` varchar(30) NOT NULL DEFAULT '' COMMENT '收货人姓名',
  `mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '联系电话',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态: 1=正常, 0=禁用',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_is_default` (`is_default`),
  KEY `idx_status` (`status`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB AUTO_INCREMENT=83 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户地址';
CREATE TABLE `user_group` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '分组名称',
  `remark` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '备注',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：1-启用 0-停用',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户分组';
CREATE TABLE `user_group_map` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `user_id` int unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `group_id` int unsigned NOT NULL DEFAULT '0' COMMENT '分组ID',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_group` (`user_id`,`group_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_group_id` (`group_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户分组关联';
CREATE TABLE `user_identity` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `user_id` int unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `name` varchar(32) NOT NULL DEFAULT '' COMMENT '真实姓名',
  `id_card` varchar(20) NOT NULL DEFAULT '' COMMENT '身份证号',
  `sex` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '性别: 0=未知 1=男 2=女',
  `birthday` date DEFAULT NULL COMMENT '生日',
  `face_image` varchar(255) NOT NULL DEFAULT '' COMMENT '人脸识别图片',
  `front_image` varchar(255) NOT NULL DEFAULT '' COMMENT '身份证正面',
  `back_image` varchar(255) NOT NULL DEFAULT '' COMMENT '身份证反面',
  `reject_reason` varchar(255) NOT NULL DEFAULT '' COMMENT '拒绝原因',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `nation` varchar(16) NOT NULL DEFAULT '' COMMENT '民族',
  `address` varchar(255) NOT NULL DEFAULT '' COMMENT '证件住址',
  `province` varchar(32) NOT NULL DEFAULT '' COMMENT '证件省份',
  `city` varchar(32) NOT NULL DEFAULT '' COMMENT '证件城市',
  `district` varchar(32) NOT NULL DEFAULT '' COMMENT '证件区县',
  `issue_authority` varchar(64) NOT NULL DEFAULT '' COMMENT '签发机关',
  `valid_period` varchar(32) NOT NULL DEFAULT '' COMMENT '有效期限',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '审核状态: 0=待审核, 1=通过, 2=拒绝',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_sex` (`sex`)
) ENGINE=InnoDB AUTO_INCREMENT=126346 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户实名认证';
CREATE TABLE `user_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `user_id` int unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `username` varchar(50) NOT NULL DEFAULT '' COMMENT '用户名快照（用户改名后仍可追溯）',
  `type` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '操作类型: 1=注册, 2=登录, 3=退出, 4=找回密码',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '标题',
  `content` json NOT NULL DEFAULT (_utf8mb4'{}') COMMENT '操作内容（JSON格式）',
  `url` varchar(255) NOT NULL DEFAULT '' COMMENT '请求URL',
  `method` varchar(10) NOT NULL DEFAULT '' COMMENT '请求方法: GET/POST/PUT/DELETE',
  `ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '操作IP',
  `user_agent` varchar(255) NOT NULL DEFAULT '' COMMENT '浏览器User-Agent',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `nickname` varchar(32) NOT NULL DEFAULT '' COMMENT '用户昵称（快照）',
  `sn` varchar(32) NOT NULL DEFAULT '' COMMENT '用户SN（快照）',
  `terminal` varchar(16) NOT NULL DEFAULT 'h5' COMMENT '终端: pc/web/weapp/official/h5/ios/android',
  `browser` varchar(255) NOT NULL DEFAULT '' COMMENT '浏览器/客户端标识（按 User-Agent 解析）',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_type` (`type`),
  KEY `idx_title` (`title`),
  KEY `idx_ip` (`ip`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB AUTO_INCREMENT=169 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户日志';
CREATE TABLE `user_token` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT 'id',
  `user_id` int NOT NULL COMMENT '用户id',
  `terminal` varchar(16) NOT NULL DEFAULT 'h5' COMMENT '客户端终端: pc/web/weapp/official/h5/ios/android',
  `token` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT '令牌',
  `expire_time` datetime DEFAULT NULL COMMENT '到期时间',
  `browser` varchar(255) NOT NULL DEFAULT '' COMMENT '浏览器/客户端标识（登录时按 User-Agent 解析）',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `token` (`token`) USING BTREE COMMENT 'token是唯一的',
  KEY `admin_id_client` (`user_id`,`terminal`)
) ENGINE=InnoDB AUTO_INCREMENT=1110 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户Token';

-- 初始数据（角色 / 菜单 / 菜单授权 / 站点配置 / 终端装修）
INSERT INTO `admin_role` (`id`, `name`, `desc`, `pid`, `sort`, `status`, `create_time`, `update_time`) VALUES (1,'运营管理员','负责商品、订单、营销日常运营',0,0,1,'2026-09-13 16:21:08','2026-11-15 18:45:08');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (1,0,'C','主页','el-icon-HomeFilled','index','index/index',0,1,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (2,0,'M','管理','el-icon-UserFilled','admin','',0,1,'2026-11-15 10:18:40','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (3,2,'C','管理员列表','','admin/admin/index','admin.admin/index',0,1,'2022-07-04 10:26:07','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (4,3,'A','新增','','','admin.admin/add',0,1,'2022-07-06 10:20:35','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (5,3,'A','编辑','','','admin.admin/edit',0,1,'2022-07-06 10:21:11','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (6,3,'A','删除','','','admin.admin/delete',0,1,'2022-07-06 10:21:48','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (8,2,'C','角色管理','','admin/admin/role','admin.role/lists',0,1,'2022-07-04 10:27:40','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (9,8,'A','新增','','','admin.role/add',0,1,'2022-07-05 14:16:30','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (10,8,'A','编辑','','','admin.role/edit',0,1,'2022-07-05 14:18:44','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (11,8,'A','删除','','','admin.role/delete',0,1,'2022-07-05 14:19:42','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (12,2,'C','菜单管理','','admin/admin/menu','admin.menu/lists',0,1,'2022-07-01 16:42:40','2026-11-15 14:00:26');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (13,12,'A','新增','','','admin.menu/add',0,1,'2022-07-06 09:55:23','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (14,12,'A','编辑','','','admin.menu/edit',0,1,'2022-07-06 10:19:15','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (15,12,'A','删除','','','admin.menu/delete',0,1,'2022-07-06 10:19:47','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (16,12,'A','详情','','','admin.menu/detail',0,1,'2022-09-21 09:59:24','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (17,2,'C','登录设备','','admin/admin/token','admin.token/lists',0,1,'2026-09-13 16:31:30','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (18,17,'A','详情','','','admin.token/detail',0,1,'2026-09-13 16:31:30','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (19,17,'A','删除','','','admin.token/delete',0,1,'2026-09-13 16:31:30','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (20,2,'C','操作日志','','admin/admin/log','admin.log/lists',0,1,'2026-11-01 13:32:15','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (21,20,'A','详情','','','admin.log/detail',0,0,'2026-11-01 13:32:15','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (22,20,'A','删除','','','admin.log/delete',0,0,'2026-11-01 13:32:15','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (23,20,'A','清空','','','admin.log/clear',0,0,'2026-11-01 13:32:15','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (24,0,'M','用户','el-icon-User','user','',0,1,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (25,24,'C','用户列表','','user/index','user.index/lists',0,1,'2022-09-23 11:39:52','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (26,25,'A','更新','','','user.index/update',0,1,'2026-09-18 13:13:01','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (27,24,'C','用户分组','','user/group','user.group/lists',0,1,'2026-11-02 18:45:49','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (28,27,'A','更新','','','user.group/update',0,0,'2026-11-02 18:45:49','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (29,27,'A','删除','','','user.group/delete',0,0,'2026-11-02 18:45:49','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (30,27,'A','编辑','','','user.group/edit',0,0,'2026-11-02 18:45:49','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (31,27,'A','新增','','','user.group/add',0,0,'2026-11-02 18:45:49','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (32,27,'A','详情','','','user.group/detail',0,0,'2026-11-02 18:45:49','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (33,24,'C','用户统计','','user/stat','user.stat/index',0,1,'2026-11-04 19:47:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (34,24,'C','实名认证','','user/identity','user.identity/lists',0,1,'2026-11-02 20:32:16','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (35,34,'A','删除','','','user.identity/delete',0,0,'2026-11-02 20:32:16','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (36,34,'A','审核','','','user.identity/audit',0,0,'2026-11-02 20:32:16','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (37,34,'A','详情','','','user.identity/detail',0,0,'2026-11-02 20:32:16','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (38,24,'C','用户地址','','user/address','user.address/lists',0,1,'2026-11-02 19:38:22','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (39,38,'A','删除','','','user.address/delete',0,0,'2026-11-02 19:38:22','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (40,38,'A','详情','','','user.address/detail',0,0,'2026-11-02 19:38:22','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (41,24,'C','用户配置','','user/config','user.config/user',0,1,'2026-11-14 17:20:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (42,41,'A','保存配置','','','user.config/setUser',0,0,'2026-11-14 17:20:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (43,24,'C','用户日志','','user/log','user.log/lists',0,1,'2026-11-02 10:12:32','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (44,43,'A','删除','','','user.log/delete',0,0,'2026-11-02 10:12:32','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (45,43,'A','清空','','','user.log/clear',0,0,'2026-11-02 10:12:32','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (46,43,'A','详情','','','user.log/detail',0,0,'2026-11-02 03:58:19','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (47,24,'C','登录设备','','user/token','user.token/lists',0,1,'2026-09-06 21:20:40','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (48,47,'A','删除','','','user.token/delete',0,0,'2026-09-06 21:20:47','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (49,47,'A','详情','','','user.token/detail',0,0,'2026-09-06 21:20:47','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (50,0,'M','内容','el-icon-Document','cms','',0,1,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (51,50,'C','文章管理','','cms/article','cms.article/lists',0,1,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (52,51,'A','更新字段','','','cms.article/update',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (53,51,'A','删除','','','cms.article/delete',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (54,51,'A','编辑','','','cms.article/edit',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (55,51,'A','新增','','','cms.article/add',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (56,51,'A','详情','','','cms.article/detail',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (57,50,'C','栏目管理','','cms/category','cms.category/lists',0,1,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (58,57,'A','更新字段','','','cms.category/update',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (59,57,'A','删除','','','cms.category/delete',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (60,57,'A','编辑','','','cms.category/edit',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (61,57,'A','新增','','','cms.category/add',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (62,57,'A','详情','','','cms.category/detail',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (67,50,'C','评论管理','','cms/comment','cms.comment/lists',0,1,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (68,67,'A','删除','','','cms.comment/delete',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (69,67,'A','审核','','','cms.comment/audit',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (70,67,'A','详情','','','cms.comment/detail',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (75,50,'C','广告位管理','','cms/adPosition','cms.adPosition/lists',0,1,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (76,75,'A','删除','','','cms.adPosition/delete',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (77,75,'A','编辑','','','cms.adPosition/edit',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (78,75,'A','新增','','','cms.adPosition/add',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (79,75,'A','详情','','','cms.adPosition/detail',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (80,50,'C','广告管理','','cms/ad','cms.ad/lists',0,1,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (81,80,'A','更新字段','','','cms.ad/update',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (82,80,'A','删除','','','cms.ad/delete',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (83,80,'A','编辑','','','cms.ad/edit',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (84,80,'A','新增','','','cms.ad/add',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (85,80,'A','详情','','','cms.ad/detail',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (86,50,'C','友情链接','','cms/link','cms.link/lists',0,1,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (87,86,'A','更新字段','','','cms.link/update',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (88,86,'A','删除','','','cms.link/delete',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (89,86,'A','编辑','','','cms.link/edit',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (90,86,'A','新增','','','cms.link/add',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (91,86,'A','详情','','','cms.link/detail',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (92,50,'C','标签管理','','cms/tag','cms.tag/lists',0,1,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (93,92,'A','更新字段','','','cms.tag/update',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (94,92,'A','删除','','','cms.tag/delete',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (95,92,'A','编辑','','','cms.tag/edit',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (96,92,'A','新增','','','cms.tag/add',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (97,92,'A','详情','','','cms.tag/detail',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (99,0,'M','应用','el-icon-Grid','app','',0,1,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (104,0,'M','设置','el-icon-Setting','sys','',0,1,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (105,104,'C','系统设置','','sys/config','sys.config/website',0,1,'2022-07-06 17:38:26','2026-11-15 14:24:12');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (106,105,'A','保存','','','sys.config/setWebsite',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (107,104,'C','素材管理','','sys/file','sys.file/lists',0,1,'2022-07-11 10:41:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (108,107,'A','上传文件','','','sys.file/file',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (109,107,'A','上传视频','','','sys.file/video',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (110,107,'A','上传图片','','','sys.file/image',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (111,107,'A','分类删除','','','sys.file/delCate',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (112,107,'A','分类编辑','','','sys.file/editCate',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (113,107,'A','分类新增','','','sys.file/addCate',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (114,107,'A','删除','','','sys.file/delete',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (115,107,'A','重命名','','','sys.file/rename',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (116,107,'A','移动','','','sys.file/move',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (117,104,'C','集成中心','','sys/integration','sys.integration/options',0,1,'2026-11-14 16:20:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (118,117,'A','连通测试','','','sys.integration/test',0,1,'2026-11-14 16:20:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (119,117,'A','保存配置','','','sys.integration/save',0,1,'2026-11-14 16:20:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (120,0,'M','维护','el-icon-SetUp','maint','',0,1,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (121,120,'C','任务管理','','maint/task','maint.queue/lists',0,1,'2026-11-13 10:06:35','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (122,121,'A','删除','','','maint.queue/delete',0,1,'2026-11-13 10:06:35','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (123,121,'A','投递任务','','','maint.queueStat/push',0,1,'2026-11-13 10:06:35','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (124,120,'C','计划任务','','maint/cron','maint.cron/lists',0,1,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (125,124,'A','立即执行','','','maint.cron/runNow',0,0,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (126,124,'A','启停','','','maint.cron/update',0,0,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (127,124,'A','删除','','','maint.cron/delete',0,0,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (128,124,'A','编辑','','','maint.cron/edit',0,0,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (129,124,'A','新增','','','maint.cron/add',0,0,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (130,124,'A','详情','','','maint.cron/detail',0,0,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (131,120,'C','执行日志','','maint/log','maint.queueLog/lists',0,1,'2026-11-13 10:06:35','2026-11-15 14:30:10');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (132,120,'C','系统信息','el-icon-Monitor','maint/info','maint.system/info',0,1,'2026-11-15 12:53:30','2026-11-15 14:30:10');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (133,99,'M','公众号','','wechat','',0,1,'2026-11-15 19:00:00','2026-11-15 19:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (134,99,'M','小程序','','mini','',0,1,'2026-11-15 19:00:00','2026-11-15 19:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (135,99,'M','APP','','app-client','',0,1,'2026-11-15 19:00:00','2026-11-15 19:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (136,99,'M','网页端','','pc','',0,1,'2026-11-15 19:00:00','2026-11-16 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (144,136,'C','网页端配置','','sys/website','sys.config/website',0,1,'2026-11-15 19:00:00','2026-11-16 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (151,99,'M','移动端','','mobile','',0,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (152,104,'C','行政区管理','','sys/city','sys.city/lists',0,1,'2026-12-04 00:00:00','2026-12-04 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (153,152,'A','新增','','','sys.city/add',0,0,'2026-12-04 00:00:00','2026-12-04 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (154,152,'A','编辑','','','sys.city/edit',0,0,'2026-12-04 00:00:00','2026-12-04 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (155,152,'A','删除','','','sys.city/delete',0,0,'2026-12-04 00:00:00','2026-12-04 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (156,104,'C','通知配置','','sys/notice','sys.notice/lists',0,1,'2026-12-04 00:00:00','2026-12-04 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (157,156,'A','新增','','','sys.notice/add',0,0,'2026-12-04 00:00:00','2026-12-04 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (158,156,'A','编辑','','','sys.notice/edit',0,0,'2026-12-04 00:00:00','2026-12-04 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (159,156,'A','删除','','','sys.notice/delete',0,0,'2026-12-04 00:00:00','2026-12-04 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (160,156,'A','发送测试','','','sys.notice/sendTest',0,0,'2026-12-04 00:00:00','2026-12-04 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `perms`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (161,104,'C','通知记录','','sys/noticeLog','sys.noticeLog/lists',0,1,'2026-12-04 00:00:00','2026-12-04 00:00:00');
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,1);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,2);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,3);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,4);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,5);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,6);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,8);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,9);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,10);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,11);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,12);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,13);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,14);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,15);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,16);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,17);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,18);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,19);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,20);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,21);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,22);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,23);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,24);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,25);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,26);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,27);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,28);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,29);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,30);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,31);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,32);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,33);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,34);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,35);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,36);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,37);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,38);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,39);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,40);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,41);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,42);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,43);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,44);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,45);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,46);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,47);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,48);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,49);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,50);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,51);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,52);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,53);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,54);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,55);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,56);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,57);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,58);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,59);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,60);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,61);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,62);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,63);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,64);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,66);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,67);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,68);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,69);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,70);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,75);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,76);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,77);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,78);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,79);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,80);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,81);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,82);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,83);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,84);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,85);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,86);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,87);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,88);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,89);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,90);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,91);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,92);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,93);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,94);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,95);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,96);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,97);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,98);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,99);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,104);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,105);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,106);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,107);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,108);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,109);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,110);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,111);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,112);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,113);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,114);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,115);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,116);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,117);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,118);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,119);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,120);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,121);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,122);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,123);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,124);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,125);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,126);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,127);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,128);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,129);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,130);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,131);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,132);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,133);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,134);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,135);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,136);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,144);
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (1,'storage','default','local','text','当前存储方式','2026-09-06 16:34:32','2026-11-10 00:21:13');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (2,'storage','local','[]','json','本地存储','2026-09-06 16:59:02','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (3,'copyright','config','[{\"key\":\"\",\"value\":\"\"}]','json','版权信息','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (4,'agreement','service_title','服务协议','text','服务协议标题','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (5,'agreement','service_content','','html','服务协议内容','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (6,'agreement','privacy_title','隐私协议','text','隐私政策标题','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (7,'agreement','privacy_content','<p><br></p>','html','隐私政策内容','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (8,'siteStatistics','clarity_code','','text','统计代码','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (9,'site','version','0.4.6','text','系统版本号','2026-11-11 12:19:07','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (10,'site','name','动说科技','text','网站名称','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (11,'site','title','动说科技','text','网页端标题','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (12,'site','logo','static/image/web_logo.png','file','网页端Logo','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (13,'site','favicon','favicon.ico','file','网页端图标','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (14,'site','url','www.movesay.com','text','站点对外地址','2026-11-11 12:19:07','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (15,'site','site_open','1','int','站点开关','2026-11-11 12:19:07','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (16,'site','desc','网站描述','text','网页端描述','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (17,'site','keywords','网站关键词','text','网页端关键词','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (18,'site','unique_identification','movesay','text','唯一标识','2026-11-11 12:19:07','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (20,'site','admin_token','{\"expire_duration\":28800,\"be_expire_duration\":3600}','json','后台token配置','2026-11-11 12:20:40','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (21,'site','user_token','{\"expire_duration\":604800,\"be_expire_duration\":3600}','json','用户token配置','2026-11-14 14:50:00','2026-11-14 14:50:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (23,'file','file_image','[\"jpg\",\"png\",\"gif\",\"jpeg\",\"webp\",\"ico\"]','json','文件上传限制(图片)','2026-11-11 12:20:40','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (24,'file','file_video','[\"wmv\",\"avi\",\"mpg\",\"mpeg\",\"3gp\",\"mov\",\"mp4\",\"flv\",\"f4v\",\"rmvb\",\"mkv\"]','json','文件上传限制(视频)','2026-11-11 12:20:40','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (25,'file','file_file','[\"zip\",\"rar\",\"txt\",\"pdf\",\"doc\",\"docx\",\"xls\",\"xlsx\",\"ppt\",\"pptx\",\"csv\",\"ftr\",\"7z\",\"gz\"]','json','文件上传限制(文件)','2026-11-11 12:20:40','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (105,'file','file_image_size','10','int','上传大小限制(图片,单位MB)','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (106,'file','file_video_size','100','int','上传大小限制(视频,单位MB)','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (107,'file','file_file_size','50','int','上传大小限制(文件,单位MB)','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (108,'beian','icp','','text','ICP备案号','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (109,'beian','police','','text','公安备案号','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (110,'beian','icp_link','','text','备案链接','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (111,'beian','copyright','','text','版权信息','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (112,'file','thumb_open','0','int','缩略图开关','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (113,'file','thumb_width','200','int','缩略图宽度','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (114,'file','thumb_height','200','int','缩略图高度','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (115,'file','thumb_crop','1','int','缩略图裁剪','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (116,'file','watermark_open','0','int','水印开关','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (117,'file','watermark_type','text','text','水印类型','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (118,'file','watermark_content','','text','水印内容','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (119,'file','watermark_position','bottom_right','text','水印位置','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (120,'file','watermark_opacity','30','int','水印透明度','2026-11-15 00:00:00','2026-11-15 00:00:00');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (26,'admin','default_image_admin_avatar','static/image/avatar.png','file','默认图片-管理员头像','2026-11-11 21:52:59','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (27,'site','default_image_qq_group','static/image/qq_group.png','file','默认图片-QQ群','2026-11-11 21:52:59','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (28,'site','default_image_customer_service','static/image/customer_service.jpg','file','默认图片-客服','2026-11-11 21:52:59','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (29,'site','default_image_menu_admin','static/image/menu_admin.png','file','默认图片-菜单管理员','2026-11-11 21:52:59','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (30,'site','default_image_menu_role','static/image/menu_role.png','file','默认图片-菜单角色','2026-11-11 21:52:59','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (31,'site','default_image_menu_dept','static/image/menu_dept.png','file','默认图片-菜单部门','2026-11-11 21:52:59','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (32,'site','default_image_menu_dict','static/image/menu_dict.png','file','默认图片-菜单字典','2026-11-11 21:52:59','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (33,'site','default_image_menu_auth','static/image/menu_auth.png','file','默认图片-菜单权限','2026-11-11 21:52:59','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (34,'site','default_image_menu_web','static/image/menu_web.png','file','默认图片-菜单站点','2026-11-11 21:52:59','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (35,'site','default_image_menu_file','static/image/menu_file.png','file','默认图片-菜单文件','2026-11-11 21:52:59','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (36,'admin','login_image','/static/image/login_image.png','file','平台后台登录图','2026-10-30 21:56:43','2026-11-12 02:36:10');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (46,'default_image','user_avatar','static/image/default_avatar.png','file','用户默认头像','2026-10-28 18:15:13','2026-10-30 18:40:06');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (48,'login','login_way','[\"1\",\"2\"]','json','登录方式','2026-10-28 18:15:13','2026-10-30 18:40:06');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (49,'login','coerce_mobile','0','int','强制绑定手机','2026-10-28 18:15:13','2026-10-30 21:55:48');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (54,'sms','sign','Movesay','text','短信签名','2026-10-30 09:49:58','2026-10-30 18:40:06');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (55,'sms','templates','{}','json','场景模板','2026-10-30 09:49:58','2026-10-30 18:40:06');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (62,'web','web_favicon','favicon.ico','file','网页端图标','2026-10-30 21:56:43','2026-10-31 22:25:14');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (63,'web','web_logo','static/image/web_logo.png','file','网页端Logo','2026-10-30 21:56:43','2026-10-31 22:25:14');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (64,'web','web_title','动说科技','text','网页端标题','2026-10-30 21:56:43','2026-10-31 22:25:14');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (65,'wap','wap_name','Movesay','text','手机端名称','2026-10-30 21:56:43','2026-10-31 22:11:35');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (66,'wap','wap_favicon','/favicon.ico','file','手机端图标','2026-10-30 21:56:43','2026-10-30 21:56:43');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (67,'wap','wap_logo','/static/image/wap_logo.png','file','手机端Logo','2026-10-30 21:56:43','2026-10-30 21:56:43');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (68,'wap','status','1','int','手机端访问状态','2026-10-30 21:56:43','2026-10-30 21:56:43');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (69,'wap','page_status','0','int','页面状态','2026-10-30 21:56:43','2026-10-30 21:56:43');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (70,'wap','page_url','','text','页面地址','2026-10-30 21:56:43','2026-10-30 21:56:43');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (100,'admin','title','Movesay 管理后台','text','后台标题','2026-11-15 08:18:35','2026-11-15 08:18:35');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (101,'admin','logo','/static/image/backend_logo.png','file','平台后台Logo','2026-11-15 08:18:35','2026-11-15 08:18:35');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (102,'admin','favicon','/favicon.ico','file','平台后台图标','2026-11-15 08:18:35','2026-11-15 08:18:35');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (103,'sms','default','aliyun','text','发送通道','2026-11-15 08:18:35','2026-11-15 08:18:35');
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (104,'web','name','动说科技','text','网站名称','2026-11-15 08:18:35','2026-11-15 08:18:35');
