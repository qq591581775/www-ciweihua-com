<?php

declare(strict_types=1);

namespace app\common\validate\sys;

use app\BaseValidate;

/**
 * 文件验证（对应 sys_file 表）
 */
class SysFileValidate extends BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'   => 'require|number',
        'cid'  => 'require|number',
        'ids'  => 'require|array',
        'name' => 'require|max:20',
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'   => '缺少id参数',
        'cid.require'  => '缺少cid参数',
        'ids.require'  => '缺少ids参数',
        'name.require' => '请填写文件名称',
        'name.max'     => '文件名称长度须为20字符内',
    ];

    /**
     * id验证场景
     *
     * @return self
     */
    public function sceneId(): self
    {
        return $this->only(['id']);
    }

    /**
     * 重命名文件场景
     *
     * @return self
     */
    public function sceneRename(): self
    {
        return $this->only(['id', 'name']);
    }

    /**
     * 移动场景
     *
     * @return self
     */
    public function sceneMove(): self
    {
        return $this->only(['ids', 'cid']);
    }

    /**
     * 删除场景
     *
     * @return self
     */
    public function sceneDelete(): self
    {
        return $this->only(['ids']);
    }
}
