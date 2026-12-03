<?php

declare(strict_types=1);

namespace app\common\model\sys;

use app\BaseModel;

/**
 * 机器人发送日志模型
 *
 * @property int    $id          日志 ID
 * @property string $channel     机器人平台
 * @property string $type        消息类型
 * @property string $title       标题
 * @property string $content     内容
 * @property int    $status      状态:0-失败 1-成功
 * @property string $result      通道响应
 * @property string $create_time 创建时间
 */
class SysBotLog extends BaseModel
{
    /**
     * 本表无 update_time 字段
     *
     * @var bool
     */
    protected $updateTime = false;

    /**
     * 获取状态描述
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return 1 === (int) ($data['status'] ?? 0) ? '成功' : '失败';
    }
}
