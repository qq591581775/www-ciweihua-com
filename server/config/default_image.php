<?php

/**
 * 默认头像等占位图（静态兜底）
 *
 * 线上值由 sys_config 的 default_image 组覆盖（见 SysConfigLogic）；
 * 这里给出静态默认，保证站点配置尚未初始化时（新库首启、队列进程、
 * CLI 任务）注册等链路不会写入 null 而触发 NOT NULL 约束。
 */
return [
    'user_avatar'  => '/static/image/default_avatar.png',
    'admin_avatar' => '/static/image/default_admin_avatar.png',
];
