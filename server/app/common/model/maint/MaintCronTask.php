<?php

declare(strict_types=1);

namespace app\common\model\maint;

use app\BaseModel;

/**
 * 计划任务模型
 *
 * @property int    $id          任务 ID
 * @property string $name       任务名称
 * @property string $handler    处理器标识
 * @property string $params     参数(JSON)
 * @property string $cron       Cron 表达式
 * @property int    $status     状态:0-停用 1-启用
 * @property int    $last_run_at 上次执行时间
 * @property int    $next_run_at 下次执行时间
 * @property int    $last_status 上次结果:0-未执行 1-成功 2-失败
 * @property string $last_error 上次错误
 * @property int    $run_count  累计执行次数
 * @property int    $create_time 创建时间
 * @property int    $update_time 更新时间
 */
class MaintCronTask extends BaseModel
{

    /**
     * 时间字段写 Unix 时间戳（本表 create_time / update_time 均为 int）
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
        return 1 === (int) ($data['status'] ?? 0) ? '启用' : '停用';
    }

    /**
     * 获取上次执行结果描述
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getLastStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return match ((int) ($data['last_status'] ?? 0)) {
            1 => '成功',
            2 => '失败',
            default => '未执行',
        };
    }
}
