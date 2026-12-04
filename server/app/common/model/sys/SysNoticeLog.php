<?php

declare(strict_types=1);

namespace app\common\model\sys;

/**
 * 系统通知发送记录
 *
 * @property int    $id        主键
 * @property int    $notice_id 通知配置ID
 * @property string $scene     场景标识
 * @property string $channel   发送方式
 * @property string $receiver  接收人
 * @property string $title     标题
 * @property string $content   内容
 * @property int    $status    状态：0-待发送 1-成功 2-失败
 * @property string $error     失败原因
 */
class SysNoticeLog extends \app\BaseModel
{
    /**
     * 表里只有 create_time
     */
    protected $updateTime = false;

    /**
     * 发送方式描述
     */
    public function getChannelDescAttr(mixed $value = null, array $data = []): string
    {
        return match ((string) ($data['channel'] ?? '')) {
            'mail'     => '邮件',
            'sms'      => '短信',
            'dingtalk' => '钉钉',
            default    => '站内',
        };
    }

    /**
     * 状态描述
     */
    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return match ((int) ($data['status'] ?? 0)) {
            1       => '成功',
            2       => '失败',
            default => '待发送',
        };
    }
}
