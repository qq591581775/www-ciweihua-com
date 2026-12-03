<?php

declare(strict_types=1);

namespace app\common\validate\maint;

use app\BaseValidate;

/**
 * 计划任务验证器
 */
class MaintCronTaskValidate extends BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'           => 'require|integer|gt:0',
        'name'         => 'require|max:100',
        'handler'      => 'require|max:64',
        'cron'         => 'require|max:64',
        'params'       => 'max:5000',
        'status'       => 'in:0,1',
        'update_field' => 'array',
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'     => '请选择计划任务',
        'id.integer'     => '任务参数格式错误',
        'id.gt'          => '任务参数格式错误',
        'name.require'   => '请输入任务名称',
        'name.max'       => '任务名称最长为100个字符',
        'handler.require' => '请选择任务处理器',
        'handler.max'    => '处理器标识过长',
        'cron.require'   => '请输入 Cron 表达式',
        'cron.max'       => 'Cron 表达式过长',
        'params.max'     => '任务参数过大',
        'status.in'      => '状态取值不正确',
    ];

    /**
     * 列表场景
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only([
            'name', 'handler', 'status', 'page_no', 'page_size', 'sort_field', 'sort_order',
        ])->remove('name', 'require')->remove('handler', 'require');
    }

    /**
     * 详情场景
     *
     * @return self
     */
    public function sceneDetail(): self
    {
        return $this->only(['id']);
    }

    /**
     * 删除场景
     *
     * @return self
     */
    public function sceneDelete(): self
    {
        return $this->only(['id']);
    }

    /**
     * 新增场景
     *
     * @return self
     */
    public function sceneAdd(): self
    {
        return $this->only(['name', 'handler', 'cron', 'params', 'status'])
            ->remove('status', 'in');
    }

    /**
     * 编辑场景
     *
     * @return self
     */
    public function sceneEdit(): self
    {
        return $this->only(['id', 'name', 'handler', 'cron', 'params', 'status'])
            ->remove('status', 'in');
    }

    /**
     * 启停场景
     *
     * @return self
     */
    public function sceneUpdate(): self
    {
        return $this->only(['id', 'status']);
    }

    /**
     * 立即执行场景
     *
     * @return self
     */
    public function sceneRun(): self
    {
        return $this->only(['id']);
    }
}
