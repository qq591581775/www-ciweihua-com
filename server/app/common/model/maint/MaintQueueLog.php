<?php

declare(strict_types=1);

namespace app\common\model\maint;

use app\BaseModel;

/**
 * 消息队列执行日志模型.
 *
 * @property int    $id          日志 ID
 * @property int    $task_id     任务 ID
 * @property string $queue       队列名
 * @property int    $status      状态:0-入队 1-开始 2-成功 3-失败
 * @property string $message     日志信息
 * @property string $create_time 创建时间
 */
class MaintQueueLog extends BaseModel
{
    /**
     * 该表无 update_time 字段.
     *
     * @var bool
     */
    protected $updateTime = false;

    /**
     * 获取状态描述.
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return match ((int) ($data['status'] ?? 0)) {
            1 => '开始',
            2 => '成功',
            3 => '失败',
            default => '入队',
        };
    }
}
