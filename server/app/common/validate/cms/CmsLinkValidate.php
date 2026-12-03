<?php

declare(strict_types=1);

namespace app\common\validate\cms;

use app\common\model\cms\CmsLink;

class CmsLinkValidate extends \app\BaseValidate
{
    protected $rule = [
        'id'           => 'require|checkLink',
        'name'         => 'require|length:1,60',
        'url'          => 'require|max:255',
        'group_name'   => 'max:30',
        'description'  => 'max:255',
        'sort'         => 'integer|egt:0',
        'status'       => 'require|in:1,0',
        'update_field' => 'require',
        'update_value' => 'require',
    ];

    protected $message = [
        'id.require'    => '参数缺失',
        'name.require'  => '请填写站点名称',
        'name.length'   => '站点名称长度须在1-60位字符',
        'url.require'   => '请填写站点链接',
        'url.max'       => '站点链接长度不能超过255',
        'group_name.max' => '分组名称长度不能超过30',
        'description.max' => '站点描述长度不能超过255',
        'sort.integer'  => '排序值不正确',
        'status.require' => '请选择状态',
        'status.in'     => '状态值错误',
    ];

    public function sceneLists(): self
    {
        return $this->only(['id', 'name', 'group_name', 'status', 'page_no', 'page_size', 'sort_field', 'sort_order'])
            ->remove('id', 'require|checkLink')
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
        return $this->only(['name', 'url', 'logo', 'group_name', 'description', 'sort', 'status']);
    }
    public function sceneEdit(): self
    {
        return $this->only(['id', 'name', 'url', 'logo', 'group_name', 'description', 'sort', 'status']);
    }
    public function sceneDelete(): self
    {
        return $this->only(['id']);
    }
    public function sceneUpdate(): self
    {
        return $this->only(['id', 'update_field', 'update_value']);
    }

    public function checkLink(mixed $value = null): bool|string
    {
        $ids = array_values(array_filter(array_map('intval', (array) $value)));
        if (empty($ids)) {
            return '参数缺失';
        }
        return CmsLink::whereIn('id', $ids)->count() === count($ids) ? true : '友情链接不存在';
    }
}
