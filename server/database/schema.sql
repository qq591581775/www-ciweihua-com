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
  `nickname` varchar(32) NOT NULL DEFAULT '' COMMENT '昵称',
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
  `url` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '权限地址: 域.控制器/动作',
  `notice` varchar(1000) NOT NULL DEFAULT '' COMMENT '页面温馨提示；空=不显示；按行分隔，一行一条',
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
CREATE TABLE `cms_agreement_consent` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `user_id` int unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `category_id` int unsigned NOT NULL DEFAULT '0' COMMENT '协议栏目ID',
  `version_id` int unsigned NOT NULL DEFAULT '0' COMMENT '协议版本ID',
  `version` varchar(32) NOT NULL DEFAULT '' COMMENT '版本号',
  `scene` varchar(16) NOT NULL DEFAULT 'view' COMMENT '场景: [register=注册 view=协议页]',
  `terminal` varchar(16) NOT NULL DEFAULT 'web' COMMENT '终端: [web wap]',
  `ip` varchar(45) NOT NULL DEFAULT '' COMMENT '客户端IP',
  `user_agent` varchar(255) NOT NULL DEFAULT '' COMMENT '客户端UA',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_category_version_scene` (`user_id`,`category_id`,`version_id`,`scene`),
  KEY `idx_category_version` (`category_id`,`version_id`),
  KEY `idx_scene_time` (`scene`,`create_time`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='协议同意记录';
CREATE TABLE `cms_agreement_version` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `category_id` int unsigned NOT NULL DEFAULT '0' COMMENT '协议栏目ID',
  `version` varchar(32) NOT NULL DEFAULT '' COMMENT '版本号',
  `title` varchar(90) NOT NULL DEFAULT '' COMMENT '版本标题',
  `summary` varchar(255) NOT NULL DEFAULT '' COMMENT '版本说明',
  `content` mediumtext COMMENT '版本正文',
  `effective_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '生效时间',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态: [1=已发布 0=草稿 2=已归档]',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_category_version` (`category_id`,`version`),
  KEY `idx_category_status` (`category_id`,`status`),
  KEY `idx_effective_time` (`effective_time`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='协议版本';
CREATE TABLE `cms_article` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `cid` int unsigned NOT NULL DEFAULT '0' COMMENT '所属栏目ID',
  `user_id` int unsigned NOT NULL DEFAULT '0' COMMENT '投稿用户ID',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT '文章标题',
  `slug` varchar(160) DEFAULT NULL COMMENT '前台访问别名',
  `image` varchar(128) NOT NULL DEFAULT '' COMMENT '文章图片',
  `author` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT '' COMMENT '作者',
  `content` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT '文章正文',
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
CREATE TABLE `cms_article_tag` (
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
  `type` varchar(32) NOT NULL DEFAULT 'normal' COMMENT '栏目类型: normal=普通栏目 single=单页 external=外部链接 product=产品 service=服务 activity=活动 case=案例 agreement=协议',
  `image` varchar(128) NOT NULL DEFAULT '' COMMENT '栏目图片',
  `desc` varchar(255) NOT NULL DEFAULT '' COMMENT '栏目描述',
  `url` varchar(255) NOT NULL DEFAULT '' COMMENT '外部链接',
  `content` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT '单页/协议正文(栏目类型为单页或协议时生效)',
  `seo_title` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO标题',
  `seo_keywords` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO关键词',
  `seo_description` varchar(255) NOT NULL DEFAULT '' COMMENT 'SEO描述',
  `is_show` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否显示:1-是;0-否',
  `description` varchar(255) NOT NULL DEFAULT '' COMMENT '栏目描述',
  `link_url` varchar(255) NOT NULL DEFAULT '' COMMENT '外部链接地址(栏目类型为外部链接时生效)',
  `slug` varchar(64) DEFAULT NULL COMMENT '协议别名(栏目类型为协议时生效)',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态: [1=显示 0=隐藏]',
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
CREATE TABLE `cms_guestbook` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `name` varchar(60) NOT NULL DEFAULT '' COMMENT '留言人',
  `contact` varchar(120) NOT NULL DEFAULT '' COMMENT '联系方式',
  `content` varchar(1000) NOT NULL DEFAULT '' COMMENT '留言内容',
  `reply` varchar(1000) NOT NULL DEFAULT '' COMMENT '回复内容',
  `reply_time` datetime DEFAULT NULL COMMENT '回复时间',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态: [0=待回复 1=已回复]',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='内容留言板';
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
CREATE TABLE `cms_nav` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
  `position` varchar(20) NOT NULL DEFAULT 'header' COMMENT '位置: [header=头部 footer=底部]',
  `pid` int unsigned NOT NULL DEFAULT '0' COMMENT '父级ID，0=顶级',
  `type` varchar(20) NOT NULL DEFAULT 'link' COMMENT '类型: [link=链接 group=分组]',
  `name` varchar(60) NOT NULL DEFAULT '' COMMENT '名称',
  `url` varchar(255) NOT NULL DEFAULT '' COMMENT '链接地址',
  `icon` varchar(60) NOT NULL DEFAULT '' COMMENT '图标',
  `target` varchar(20) NOT NULL DEFAULT '_self' COMMENT '打开方式: [_self=当前窗口 _blank=新窗口]',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态: [1=显示 0=隐藏]',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_position_pid` (`position`, `pid`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='站点导航';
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
CREATE TABLE `maint_cron_task` (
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
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='计划任务表';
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
CREATE TABLE `maint_queue_task` (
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
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='消息队列任务表';
CREATE TABLE `sys_bot_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `channel` varchar(32) NOT NULL DEFAULT '' COMMENT '机器人平台',
  `type` varchar(16) NOT NULL DEFAULT 'text' COMMENT '消息类型',
  `title` varchar(255) NOT NULL DEFAULT '' COMMENT '标题',
  `content` text COMMENT '内容',
  `result` varchar(500) NOT NULL DEFAULT '' COMMENT '通道响应',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态:0-失败 1-成功',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='机器人发送日志表';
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
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (1,0,'C','主页','el-icon-HomeFilled','index/index','',0,1,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (2,0,'M','管理','el-icon-UserFilled','','',0,1,'2026-11-15 10:18:40','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (3,2,'C','管理员列表','','admin.admin/lists','1.「用户名」筛选框同时匹配用户名、手机号、邮箱三列，填任一种都能查到。\n2.状态开关走的是「编辑」接口：后端会按提交上来的参数重建这个角色、部门与岗位绑定，并且禁用会立即让该管理员的全部登录令牌过期。\n3.超级管理员不显示状态开关与删除按钮，后端同样拒绝禁用或删除超级管理员。\n4.「部门 / 岗位」分别来自 department、jobs 插件，插件未安装时整栏隐藏；「角色」列按 admin_role_map 实时反查。\n5.登录信息（IP / 时间）不在本表维护，以「操作日志」的记录为准。\n6.可排序的表头只有 ID 与创建时间；其余列在后端的排序白名单之外，点了也不会变。',0,1,'2022-07-04 10:26:07','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (4,3,'A','新增','','admin.admin/add','',0,1,'2022-07-06 10:20:35','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (5,3,'A','编辑','','admin.admin/edit','',0,1,'2022-07-06 10:21:11','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (6,3,'A','删除','','admin.admin/delete','',0,1,'2022-07-06 10:21:48','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (8,2,'C','角色管理','','admin.role/lists','1.角色只决定「能看到哪些页面与哪些按钮」，与部门、岗位无关；授权关系存在 admin_menu_map。\n2.默认按排序值倒序、同值再按ID倒序；点表头改成按所点列排序，取消排序即回到默认口径。\n3.「管理员人数」是逐行数出来的，不参与排序；角色下没有管理员时显示 0。\n4.删除有保护：该角色下还有管理员时不允许删除。\n5.「分配权限」保存后会清权限缓存，但菜单是登录时下发的，相关管理员要刷新或重新登录才能看到新的菜单与按钮。\n6.编辑弹窗只提交名称、备注、排序，已授权菜单会原样回传，不会因为编辑而清空权限。\n7.筛选支持 ID、名称、备注（后两个是包含匹配）与创建时间区间；条件清空即回到全部。',0,1,'2022-07-04 10:27:40','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (9,8,'A','新增','','admin.role/add','',0,1,'2022-07-05 14:16:30','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (10,8,'A','编辑','','admin.role/edit','',0,1,'2022-07-05 14:18:44','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (11,8,'A','删除','','admin.role/delete','',0,1,'2022-07-05 14:19:42','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (12,2,'C','菜单管理','','admin.menu/lists','1.类型三档：目录只做分组、菜单对应一个页面、按钮对应一个操作权限；「新增子项」只在目录与菜单上出现，按钮不能作为父级。\n2.「权限地址」写成「控制器/动作」形式（如 admin.menu/lists），后端按它验权；前端也按控制器名推导页面，必须与真实控制器一致。\n3.菜单不再单独维护路由路径、组件与参数；页面路径按权限地址的控制器名推导，一级目录按名称映射。\n4.「状态」隐藏后侧栏不显示，路由仍然可以访问。\n5.删除菜单会连带清掉角色与这条菜单的授权记录；整表加载再转树，没有分页与表头排序。\n6.筛选是按命中项过滤这棵树：命中的行连同上级一起显示，点「查询」后自动展开全部。',0,1,'2022-07-01 16:42:40','2026-11-15 14:00:26');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (13,12,'A','新增','','admin.menu/add','',0,1,'2022-07-06 09:55:23','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (14,12,'A','编辑','','admin.menu/edit','',0,1,'2022-07-06 10:19:15','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (15,12,'A','删除','','admin.menu/delete','',0,1,'2022-07-06 10:19:47','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (16,12,'A','详情','','admin.menu/detail','',0,1,'2022-09-21 09:59:24','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (17,2,'C','登录设备','','admin.token/lists','1.一个管理员在同一终端可以并存多条登录记录：每次登录新发一枚令牌，两个浏览器 / 两台设备同时在线、互不顶下线。\n2.「最近活跃」取 update_time：登录后每次请求都会续，所以它是该设备最后一次调接口的时间。\n3.状态是算出来的：过期时间晚于当前时间即「有效」，否则「已过期」，过期不会自动删行。\n4.「下线」= 删记录并清掉该 token 的登录缓存，该设备立刻需要重新登录。',0,1,'2026-09-13 16:31:30','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (18,17,'A','详情','','admin.token/detail','',0,1,'2026-09-13 16:31:30','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (19,17,'A','删除','','admin.token/delete','',0,1,'2026-09-13 16:31:30','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (20,2,'C','操作日志','','admin.log/lists','1.这里记的是「谁在后台做了什么」：只记录上行请求（POST/PUT/PATCH/DELETE），查看列表、详情这类 GET 读操作不落库。\n2.「操作」取自后端控制器方法的注释首行，改注释即改这里的文案；「访问链接」是实际请求的接口地址。\n3.「请求参数」里的密码、密钥、令牌等敏感字段已打码为 ******，不会明文留痕；超长内容会截断为占位标记。\n4.被权限拦下、演示模式拦下的请求到不了控制器，不会记录；日志模块自身的操作也不记录。\n5.「客户端」记录本次请求所属终端（admin/pc/web/weapp/official/h5/ios/android），后台账号当前为 admin。\n6.可排序的表头只有 ID 与操作时间；操作时间筛选是闭区间，按所选时间点（含端点）过滤。\n7.「删除」只删日志行；「清空日志」一次清全表，不可恢复。',0,1,'2026-11-01 13:32:15','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (21,20,'A','详情','','admin.log/detail','',0,0,'2026-11-01 13:32:15','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (22,20,'A','删除','','admin.log/delete','',0,0,'2026-11-01 13:32:15','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (23,20,'A','清空','','admin.log/clear','',0,0,'2026-11-01 13:32:15','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (24,0,'M','用户','el-icon-User','','',0,1,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (25,24,'C','用户列表','','user.index/lists','1.账号一律由用户在网页端 / 手机端自行注册，后台不提供新增、编辑与删除，只做只读查看；后台能改的只有「状态」和「用户分组 / 用户等级」归属。\n2.状态开关即时生效：禁用后该用户无法再登录（账号密码与短信验证码均被拦截），但已登录设备在令牌有效期内仍可继续使用。\n3.用户名、手机号、邮箱、昵称均要求全站唯一，重复会被直接拒绝；注册时没填用户名就由系统自动生成（u + 日期 + 随机字符），用户SN（8位日期+4位字母数字）由系统生成、后台不可改。\n4.「用户分组 / 用户等级」栏只读展示，改归属要勾选用户后用工具栏「批量改分组」「批量改等级」整批调整；停用的分组与等级置灰可见但选不了。\n5.等级另有「未定级」一档，可把已定级的人整批摘回去；分组与等级本身在「用户分组」「用户等级」页维护。\n6.表头中用户ID / 用户SN、注册时间均可点击排序。',0,1,'2022-09-23 11:39:52','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (26,25,'A','更新','','user.index/update','',0,1,'2026-09-18 13:13:01','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (27,24,'C','用户分组','','user.group/lists','1.分组是给账号归类的字典。用户在网页端 / 手机端注册时默认落进「默认分组」，后台在「用户列表」的「用户分组」栏直接改，本页面只维护分组本身。\n2.「用户数」含回收站里的账号。只要底下还挂着人（哪怕已删除），这个分组就删不掉，要删先把人移走。\n3.停用不等于删除。已挂在该分组上的用户照常显示分组名，只是用户列表的下拉里不能再选它（置灰可见）。\n4.排序值大的排前面，用户列表的分组筛选与行内下拉都按这个顺序排。\n5.分组名称全站唯一，且删除是软删除——名字删掉后也不能再给新分组用。',0,1,'2026-11-02 18:45:49','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (28,27,'A','更新','','user.group/update','',0,0,'2026-11-02 18:45:49','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (29,27,'A','删除','','user.group/delete','',0,0,'2026-11-02 18:45:49','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (30,27,'A','编辑','','user.group/edit','',0,0,'2026-11-02 18:45:49','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (31,27,'A','新增','','user.group/add','',0,0,'2026-11-02 18:45:49','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (32,27,'A','详情','','user.group/detail','',0,0,'2026-11-02 18:45:49','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (33,24,'C','用户统计','','user.stat/index','',0,1,'2026-11-04 19:47:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (34,24,'C','实名认证','','user.identity/lists','1.实名认证由用户自己在网页端 / 手机端提交，人像面、国徽面、手持三张照片都要传；后台只做审核与删除，不代用户填——替别人签一份实名等于平台自己造假。\n2.性别、出生日期、省市区一律按证件号现算（前 6 位是区划码），前端传什么都不认；区划字典是老区划口径，约三成证件号推不出区县，推不出的空栏由审核员在审核弹窗补录。\n3.审核弹窗一次写完状态与那几个补录栏：识别错了可以改判性别 / 生日（生日清空落 NULL），驳回必须填原因。\n4.一个身份证号只允许一个账号「已认证」，他人已通过时本账号再提交会被拒；通过后用户自己改不了，要重做只能由后台删除这条记录。\n5.重新提交会把状态退回「待审核」，并清空上一次的驳回原因。\n6.删除是硬删除、不进回收站：表里存的是姓名与证件号，账号注销后继续压着是风险，提交轨迹看「用户日志」。「用户」框一个顶四个（用户ID / 用户名 / 手机号 / 昵称），状态页签的计数跟着当前筛选走、只有状态本身除外。',0,1,'2026-11-02 20:32:16','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (35,34,'A','删除','','user.identity/delete','',0,0,'2026-11-02 20:32:16','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (36,34,'A','审核','','user.identity/audit','',0,0,'2026-11-02 20:32:16','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (37,34,'A','详情','','user.identity/detail','',0,0,'2026-11-02 20:32:16','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (38,24,'C','用户地址','','user.address/lists','1.收货地址由用户自己在网页端 / 手机端新增、修改与删除，后台只查与删，不提供编辑——替用户改收件人等于签了一个寄不到的地址。\n2.「地址类型」就是默认标记：每个用户最多一条默认地址，用户在「设为默认」时系统会自动顶掉原来那条。\n3.每个用户最多保存 20 条；第一条无条件成为默认地址，否则后续下单不知道该用哪一条。\n4.「无地址的用户」按用户表实算（含回收站里的账号，它们照样留着地址），不是用「用户总数 - 有地址的用户数」相减。\n5.删除是软删除：行留在表里供以后订单回溯，用户端立刻不再可选；删掉的正好是默认地址时，剩下最早的一条会自动顶上来。\n6.「所在地区」一个框同时命中省 / 市 / 区三段——核心没有区划字典，三段都是用户自己填的文本。',0,1,'2026-11-02 19:38:22','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (39,38,'A','删除','','user.address/delete','',0,0,'2026-11-02 19:38:22','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (40,38,'A','详情','','user.address/detail','',0,0,'2026-11-02 19:38:22','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (41,24,'C','用户配置','','user.config/user','',0,1,'2026-11-14 17:20:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (42,41,'A','保存配置','','user.config/setUser','',0,0,'2026-11-14 17:20:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (43,24,'C','用户日志','','user.log/lists','1.这里记的是「用户账号发生了什么」：注册、登录、退出、找回密码四类事件，由用户端触发时自动写入，后台只读、不可改。\n2.注册只记一行「注册」，登录态由登录接口单独记「登录」，不再出现没有实际登录的幽灵设备。\n3.用户名、昵称与 SN 都是写入时的快照，用户改名或注销后日志仍可读；「用户」框现查在册用户，要找已注销用户的历史请用折叠区里的「用户名 / 昵称 / 用户SN」几栏。\n4.「浏览器」按操作时的 User-Agent 解析，与「登录设备」同源。\n5.可排序的表头只有 ID 与操作时间；操作时间筛选是闭区间，按所选时间点（含端点）过滤。\n6.「删除」只删日志行；「清空日志」一次清全表，不可恢复。',0,1,'2026-11-02 10:12:32','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (44,43,'A','删除','','user.log/delete','',0,0,'2026-11-02 10:12:32','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (45,43,'A','清空','','user.log/clear','',0,0,'2026-11-02 10:12:32','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (46,43,'A','详情','','user.log/detail','',0,0,'2026-11-02 03:58:19','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (47,24,'C','登录设备','','user.token/lists','1.一个用户在同一终端可以并存多条登录记录：每次登录新发一枚令牌，两个浏览器 / 两台设备同时在线、互不顶下线；找回密码会让该用户全部令牌立即过期。\n2.「最近活跃」取 update_time：登录后每次请求都会续，所以它是该设备最后一次调接口的时间；表里没有登录 IP 与设备名。\n3.状态是算出来的：过期时间晚于当前时间即「有效」，否则「已过期」，过期不会自动删行。\n4.「下线」= 删记录并清掉该 token 的登录缓存，该设备立刻需要重新登录；用户自己在手机端/PC 端的「登录设备」页也能下线其他设备（下线不了当前正在用的这台）。',0,1,'2026-09-06 21:20:40','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (48,47,'A','删除','','user.token/delete','',0,0,'2026-09-06 21:20:47','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (49,47,'A','详情','','user.token/detail','',0,0,'2026-09-06 21:20:47','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (50,0,'M','内容','el-icon-Document','','',0,1,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (51,50,'C','文章管理','','cms.article/lists','1.文章由平台后台撰写发布，用户端只读；当前没有投稿与审核环节，所以也没有作者列——要开放用户投稿得先补文章的归属与审核列。\n2.「所属栏目」这一筛选项筛的是该栏目及其全部下级栏目，点父栏目能看到小栏目里的文章。\n3.浏览量 = 虚拟 + 实际：虚拟数在编辑表单里填，实际数由前台每打开一次详情累加；编辑时只改虚拟数，避免手改把真实数据写歪。\n4.「允许评论」关掉后前台不再收新评论，已经收到的仍留在库里，按文章与审核状态过滤展示。\n5.填了「跳转链接」后，前台点这篇文章直接跳该地址；没带协议前缀会自动补 https://。\n6.发布时间不填就落当前时间——前台默认按发布时间排，留空的文章会一直沉底。\n7.删除只删文章本身，评论不级联删除：评论留着才能回溯这篇文章发过什么。',0,1,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (52,51,'A','更新字段','','cms.article/update','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (53,51,'A','删除','','cms.article/delete','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (54,51,'A','编辑','','cms.article/edit','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (55,51,'A','新增','','cms.article/add','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (56,51,'A','详情','','cms.article/detail','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (57,50,'C','栏目管理','','cms.category/lists','1.栏目是文章的归档目录，支持多级；「上级栏目」留空即顶级栏目。\n2.三种类型各有用途：普通栏目装文章；「单页」把正文自己当一个页面（如「关于我们」）；「外部链接」填了地址后前台直接跳转，不装文章。\n3.列表默认给整棵树；一旦带上筛选条件，命中的栏目会连同它的上级一起显示，最上层那一行只在这次响应里当根节点，不回写库里的层级。\n4.删除有两道护栏：栏下有文章、或还有子栏目时会被拒绝——先移走内容再删，避免一次误操作带走整棵子树。\n5.「隐藏」只是前台不出这一栏，后台的栏目树照常返回（置灰显示），文章也仍然可以挂进去。\n6.排序值大的排在前面；「单页」正文只在类型是单页时才入库，切换类型不会清空别的字段。',0,1,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (58,57,'A','更新字段','','cms.category/update','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (59,57,'A','删除','','cms.category/delete','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (60,57,'A','编辑','','cms.category/edit','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (61,57,'A','新增','','cms.category/add','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (62,57,'A','详情','','cms.category/detail','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (63,50,'C','协议管理','','cms.category/lists','协议页是独立页面，前台不带站点头部与底部。',0,1,'2026-11-14 22:04:12','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (64,63,'A','重建SEO','','cms.seo/rebuild','',0,1,'2026-11-15 03:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (65,63,'A','版本详情','','cms.agreementVersion/detail','',0,1,'2026-11-15 03:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (66,50,'C','单页管理','','cms.category/lists','单页不进入资讯列表，适合品牌故事、帮助中心、联系我们等固定内容。',0,1,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (67,50,'C','评论管理','','cms.comment/lists','1.评论只能由登录用户在文章下发，后台不代写也不改内容，只有「通过 / 驳回 / 删除」三个动作。\n2.「待审核」的评论前台不展示，「已通过」才对用户可见；驳回必须填审核意见，意见随这条评论一起存档。\n3.「用户」框一个顶四个：用户ID（关键词为纯数字时精确匹配）/ 用户名 / 昵称 / 手机号。\n4.文章被删除后它的评论仍然列得出来，标题旁会标出「文章已删除」，方便回溯这篇文章收过什么。\n5.删除是软删除，留行为的是审计轨迹；前台按审核状态与文章是否允许评论过滤。\n6.状态页签的计数跟着当前筛选走，只有「审核状态」本身除外——否则点了某个页签其余页签会全归零。',0,1,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (68,67,'A','删除','','cms.comment/delete','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (69,67,'A','审核','','cms.comment/audit','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (70,67,'A','详情','','cms.comment/detail','',0,0,'2026-11-03 18:25:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (71,50,'C','留言板','','cms.guestbook/lists','',0,1,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (72,71,'A','删除','','cms.guestbook/delete','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (73,71,'A','回复','','cms.guestbook/reply','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (74,71,'A','详情','','cms.guestbook/detail','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (75,50,'C','广告位管理','','cms.adPosition/lists','',0,1,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (76,75,'A','删除','','cms.adPosition/delete','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (77,75,'A','编辑','','cms.adPosition/edit','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (78,75,'A','新增','','cms.adPosition/add','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (79,75,'A','详情','','cms.adPosition/detail','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (80,50,'C','广告管理','','cms.ad/lists','',0,1,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (81,80,'A','更新字段','','cms.ad/update','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (82,80,'A','删除','','cms.ad/delete','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (83,80,'A','编辑','','cms.ad/edit','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (84,80,'A','新增','','cms.ad/add','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (85,80,'A','详情','','cms.ad/detail','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (86,50,'C','友情链接','','cms.link/lists','',0,1,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (87,86,'A','更新字段','','cms.link/update','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (88,86,'A','删除','','cms.link/delete','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (89,86,'A','编辑','','cms.link/edit','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (90,86,'A','新增','','cms.link/add','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (91,86,'A','详情','','cms.link/detail','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (92,50,'C','标签管理','','cms.tag/lists','',0,1,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (93,92,'A','更新字段','','cms.tag/update','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (94,92,'A','删除','','cms.tag/delete','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (95,92,'A','编辑','','cms.tag/edit','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (96,92,'A','新增','','cms.tag/add','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (97,92,'A','详情','','cms.tag/detail','',0,0,'2026-11-15 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (98,50,'C','自动内联','','cms.tag/lists','文章正文按标签关键词自动链到相关列表，每个关键词每篇只链一次。',0,1,'2026-11-14 22:04:12','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (99,0,'M','应用','el-icon-Grid','','',0,1,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (104,0,'M','设置','el-icon-Setting','','',0,1,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (105,104,'C','系统设置','','sys.config/website','1.本页是站点级配置，按「基础配置 / 平台配置 / web配置 / wap配置 / 上传配置」五个选项卡各自保存自己那几项，互不覆盖。\n2.带 * 的为必填项；保存只提交当前选项卡里出现的键，切到别的选项卡不会丢。\n3.站点开关、版权信息、统计代码这类项目改完即生效，前台需要刷新或清缓存才看到。',0,1,'2022-07-06 17:38:26','2026-11-15 14:24:12');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (106,105,'A','保存','','sys.config/setWebsite','',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (107,104,'C','素材管理','','sys.file/lists','1.素材统一入库：图片、视频、文件按三个页签分列，上传后走同一个 sys_file 表。\n2.「分类」是素材管理自己的分组树，删除分类会连带清掉该分类下的素材。\n3.已上传素材按原地址访问，修改存储方式不影响历史文件；切云端前先同步 public 目录。',0,1,'2022-07-11 10:41:36','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (108,107,'A','上传文件','','sys.file/file','',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (109,107,'A','上传视频','','sys.file/video','',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (110,107,'A','上传图片','','sys.file/image','',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (111,107,'A','分类删除','','sys.file/delCate','',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (112,107,'A','分类编辑','','sys.file/editCate','',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (113,107,'A','分类新增','','sys.file/addCate','',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (114,107,'A','删除','','sys.file/delete','',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (115,107,'A','重命名','','sys.file/rename','',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (116,107,'A','移动','','sys.file/move','',0,0,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (117,104,'C','集成中心','','sys.integration/options','',0,1,'2026-11-14 16:20:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (118,117,'A','连通测试','','sys.integration/test','',0,1,'2026-11-14 16:20:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (119,117,'A','保存配置','','sys.integration/save','',0,1,'2026-11-14 16:20:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (120,0,'M','维护','el-icon-SetUp','','',0,1,'2026-11-14 00:00:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (121,120,'C','任务管理','','maint.queueTask/lists','',0,1,'2026-11-13 10:06:35','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (122,121,'A','删除','','maint.queueTask/delete','',0,1,'2026-11-13 10:06:35','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (123,121,'A','投递任务','','maint.queue/push','',0,1,'2026-11-13 10:06:35','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (124,120,'C','计划任务','','maint.cronTask/lists','',0,1,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (125,124,'A','立即执行','','maint.cronTask/runNow','',0,0,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (126,124,'A','启停','','maint.cronTask/update','',0,0,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (127,124,'A','删除','','maint.cronTask/delete','',0,0,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (128,124,'A','编辑','','maint.cronTask/edit','',0,0,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (129,124,'A','新增','','maint.cronTask/add','',0,0,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (130,124,'A','详情','','maint.cronTask/detail','',0,0,'2026-11-14 16:25:00','2026-11-15 13:58:39');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (131,120,'C','执行日志','','maint.queueLog/lists','',0,1,'2026-11-13 10:06:35','2026-11-15 14:30:10');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (132,120,'C','系统信息','el-icon-Monitor','maint.system/info','',0,1,'2026-11-15 12:53:30','2026-11-15 14:30:10');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (133,99,'M','公众号','','','',0,1,'2026-11-15 19:00:00','2026-11-15 19:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (134,99,'M','小程序','','','',0,1,'2026-11-15 19:00:00','2026-11-15 19:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (135,99,'M','APP','','','',0,1,'2026-11-15 19:00:00','2026-11-15 19:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (136,99,'M','网页端','','','',0,1,'2026-11-15 19:00:00','2026-11-16 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (144,136,'C','网页端配置','','sys.config/website','',0,1,'2026-11-15 19:00:00','2026-11-16 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (151,99,'M','移动端','','','',0,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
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
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,65);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,66);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,67);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,68);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,69);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,70);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,71);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,72);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,73);
INSERT INTO `admin_menu_map` (`role_id`, `menu_id`) VALUES (1,74);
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
INSERT INTO `sys_config` (`id`, `group`, `name`, `value`, `type`, `title`, `create_time`, `update_time`) VALUES (50,'login','login_agreement','1','int','政策协议','2026-10-28 18:15:13','2026-10-30 18:40:06');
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
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (152,50,'C','导航管理','','cms.nav/lists','头部与底部导航统一在这里维护；头部为平铺链接，底部用「分组」做栏目标题，再在分组下挂链接。排序值小的在前，隐藏后前台不显示。',0,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (153,152,'A','新增','','cms.nav/add','',0,0,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (154,152,'A','编辑','','cms.nav/edit','',0,0,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (155,152,'A','删除','','cms.nav/delete','',0,0,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `admin_menu` (`id`, `pid`, `type`, `name`, `icon`, `url`, `notice`, `sort`, `is_show`, `create_time`, `update_time`) VALUES (156,152,'A','更新字段','','cms.nav/update','',0,0,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (1,'header',0,'link','首页','/','','_self',1,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (2,'header',0,'link','产品','/products','','_self',2,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (3,'header',0,'link','服务','/services','','_self',3,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (4,'header',0,'link','案例','/cases','','_self',4,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (5,'header',0,'link','资讯','/news','','_self',5,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (6,'header',0,'link','活动','/events','','_self',6,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (7,'header',0,'link','联系','/contact','','_self',7,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (8,'footer',0,'group','产品与服务','','','_self',1,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (9,'footer',0,'group','关于与资讯','','','_self',2,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (10,'footer',0,'group','支持与协议','','','_self',3,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (11,'footer',8,'link','产品','/products','','_self',1,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (12,'footer',8,'link','服务','/services','','_self',2,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (13,'footer',8,'link','案例','/cases','','_self',3,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (14,'footer',9,'link','关于我们','/about','','_self',1,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (15,'footer',9,'link','资讯','/news','','_self',2,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (16,'footer',9,'link','活动','/events','','_self',3,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (17,'footer',10,'link','联系我们','/contact','','_self',1,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (18,'footer',10,'link','服务条款','/terms','','_self',2,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (19,'footer',10,'link','隐私政策','/privacy','','_self',3,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
INSERT INTO `cms_nav` (`id`, `position`, `pid`, `type`, `name`, `url`, `icon`, `target`, `sort`, `status`, `create_time`, `update_time`) VALUES (20,'footer',10,'link','Cookie 政策','/cookie','','_self',4,1,'2026-11-16 00:00:00','2026-11-16 00:00:00');
