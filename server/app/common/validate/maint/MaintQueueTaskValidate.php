<?php

declare(strict_types=1);

namespace app\common\validate\maint;

use app\BaseValidate;

/**
 * 消息队列任务验证器
 */
class MaintQueueTaskValidate extends BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'           => 'require|integer|gt:0',
        'queue'        => 'max:64',
        'job'          => 'max:64',
        'payload'      => 'max:2000',
        'delay'        => 'integer|egt:0',
        'update_field' => 'array',
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'     => '请选择任务',
        'id.integer'     => '任务参数格式错误',
        'id.gt'          => '任务参数格式错误',
        'queue.max'      => '队列名最长为64个字符',
        'payload.max'    => '任务负载过大',
        'delay.integer'  => '延迟秒数格式错误',
        'delay.egt'      => '延迟秒数不能为负数',
    ];

    /**
     * 列表场景
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only([
            'queue', 'job', 'status', 'page_no', 'page_size', 'sort_field', 'sort_order',
        ])
            ->remove('queue', 'require')
        ;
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
     * 投递场景
     *
     * @return self
     */
    public function scenePush(): self
    {
        return $this->only(['queue', 'job', 'payload', 'delay']);
    }
}
