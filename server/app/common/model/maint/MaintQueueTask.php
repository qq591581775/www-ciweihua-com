<?php

declare(strict_types=1);

namespace app\common\model\maint;

use app\BaseModel;

/**
 * 消息队列任务模型.
 *
 * @property int    $id           任务 ID
 * @property string $queue        队列名
 * @property string $payload      任务负载(JSON)
 * @property int    $status       状态:0-待处理 1-处理中 2-成功 3-失败
 * @property int    $retry_count  重试次数
 * @property int    $max_retry    最大重试次数
 * @property string $available_at 可执行时间
 * @property string $error        最后一次错误
 * @property string $create_time  创建时间
 * @property string $update_time  更新时间
 */
class MaintQueueTask extends BaseModel
{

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
            1 => '处理中',
            2 => '成功',
            3 => '失败',
            default => '待处理',
        };
    }
}
