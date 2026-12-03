<?php

declare(strict_types=1);

namespace app\common\validate\maint;

use app\BaseValidate;

/**
 * 消息队列执行日志验证器
 */
class MaintQueueLogValidate extends BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'queue'        => 'require|max:64',
        'status'       => 'in:0,1,2,3',
        'update_field' => 'array',
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'queue.require' => '请选择队列',
        'queue.max'     => '队列名最长为64个字符',
        'status.in'     => '状态不正确',
    ];

    /**
     * 列表场景
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only([
            'queue', 'status', 'page_no', 'page_size', 'sort_field', 'sort_order',
        ])
            ->remove('queue', 'require')
        ;
    }
}
