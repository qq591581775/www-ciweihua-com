<?php

declare(strict_types=1);

namespace app\common\validate\cms;

use app\common\model\cms\CmsNav;

class CmsNavValidate extends \app\BaseValidate
{
    protected $rule = [
        'id'           => 'require|checkNav',
        'position'     => 'require|in:header,footer',
        'pid'          => 'integer|egt:0',
        'type'         => 'require|in:link,group',
        'name'         => 'require|length:1,60',
        'url'          => 'max:255',
        'icon'         => 'max:60',
        'target'       => 'in:_self,_blank',
        'sort'         => 'integer|egt:0',
        'status'       => 'require|in:1,0',
        'update_field' => 'require',
        'update_value' => 'require',
    ];

    protected $message = [
        'id.require'      => '参数缺失',
        'position.require' => '请选择导航位置',
        'position.in'     => '导航位置错误',
        'pid.integer'     => '父级参数错误',
        'type.require'    => '请选择类型',
        'type.in'         => '类型错误',
        'name.require'    => '请填写导航名称',
        'name.length'     => '导航名称长度须在1-60位字符',
        'url.max'         => '链接地址长度不能超过255',
        'icon.max'        => '图标长度不能超过60',
        'target.in'       => '打开方式错误',
        'sort.integer'    => '排序值不正确',
        'status.require'  => '请选择状态',
        'status.in'       => '状态值错误',
    ];

    public function sceneLists(): self
    {
        return $this->only(['id', 'position', 'type', 'name', 'status'])
            ->remove('id', 'require|checkNav')
            ->remove('position', 'require|in')
            ->remove('type', 'require|in')
            ->remove('name', 'require|length')
            ->remove('status', 'require')
        ;
    }

    public function sceneDetail(): self
    {
        return $this->only(['id']);
    }

    public function sceneAdd(): self
    {
        return $this->only(['position', 'pid', 'type', 'name', 'url', 'icon', 'target', 'sort', 'status']);
    }

    public function sceneEdit(): self
    {
        return $this->only(['id', 'position', 'pid', 'type', 'name', 'url', 'icon', 'target', 'sort', 'status']);
    }

    public function sceneDelete(): self
    {
        return $this->only(['id']);
    }

    public function sceneUpdate(): self
    {
        return $this->only(['id', 'update_field', 'update_value']);
    }

    public function checkNav(mixed $value = null): bool|string
    {
        $ids = array_values(array_filter(array_map('intval', (array) $value)));
        if (empty($ids)) {
            return '参数缺失';
        }

        return CmsNav::whereIn('id', $ids)->count() === count($ids) ? true : '导航不存在';
    }
}
