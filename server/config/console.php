<?php
// +----------------------------------------------------------------------
// | 控制台配置
// +----------------------------------------------------------------------

return [
    // 指令定义
    'commands' => [
        // 消息队列常驻消费（官方 think-queue Worker 包装，回写队列审计表）
        'queue:consume' => \app\common\command\WorkCommand::class,
        // 计划任务调度
        'cron:run'      => \app\common\command\CronCommand::class,
        // CMS 静态 SEO 快照重建
        'cms:seo'       => \app\common\command\CmsSeo::class,
        // 鲜花交易所行情推进
        'exchange:tick' => \app\common\command\ExchangeTick::class,
        // 官网静态产品 / 服务 / 案例 / 活动内容迁入 CMS
        'cms:channel-seed' => \app\common\command\CmsChannelSeed::class,
    ],
];
