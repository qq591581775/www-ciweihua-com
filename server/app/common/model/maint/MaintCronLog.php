<?php

declare(strict_types=1);

namespace app\common\model\maint;

use app\BaseModel;

/**
 * 计划任务执行日志模型
 *
 * @property int    $id          日志 ID
 * @property int    $task_id     任务 ID
 * @property int    $status      状态:1-成功 2-失败
 * @property string $output      执行输出
 * @property int    $duration    耗时(毫秒)
 * @property int    $create_time 创建时间
 */
class MaintCronLog extends BaseModel
{
    /**
     * 本表无 update_time 字段
     *
     * @var bool
     */
    protected $updateTime = false;

    /**
     * 时间字段写 Unix 时间戳
     *
     * @var string
     */
    protected $autoWriteTimestamp = 'int';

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
