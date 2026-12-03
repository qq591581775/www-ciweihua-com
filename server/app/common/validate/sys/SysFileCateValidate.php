<?php

declare(strict_types=1);

namespace app\common\validate\sys;

use app\BaseValidate;

/**
 * 文件分类验证（对应 sys_file_cate 表）
 */
class SysFileCateValidate extends BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'   => 'require|number',
        'type' => 'require|in:10,20,30',
        'pid'  => 'require|number',
        'name' => 'require|max:20',
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'   => '缺少id参数',
        'type.require' => '缺少type参数',
        'pid.require'  => '缺少pid参数',
        'name.require' => '请填写分组名称',
        'name.max'     => '分组名称长度须为20字符内',
    ];

    /**
     * 新增分类场景
     *
     * @return self
     */
    public function sceneAdd(): self
    {
        return $this->only(['type', 'pid', 'name']);
    }

    /**
     * 编辑分类场景
     *
     * @return self
     */
    public function sceneEdit(): self
    {
        return $this->only(['id', 'name']);
    }

    /**
     * 删除分类场景
     *
     * @return self
     */
    public function sceneDelete(): self
    {
        return $this->only(['id']);
    }
}
