<?php

declare(strict_types=1);

namespace app\common\validate\cms;

use app\common\model\cms\CmsAd;

class CmsAdValidate extends \app\BaseValidate
{
    protected $rule = [
        'id'            => 'require|checkAd',
        'position_id'   => 'require|integer|gt:0',
        'title'         => 'require|length:1,120',
        'link_url'      => 'max:255',
        'sort'          => 'integer|egt:0',
        'status'        => 'require|in:1,0',
        'update_field'  => 'require',
        'update_value'  => 'require',
    ];

    protected $message = [
        'id.require'         => '参数缺失',
        'position_id.require' => '请选择广告位',
        'position_id.gt'     => '请选择广告位',
        'title.require'      => '请填写广告标题',
        'title.length'       => '广告标题长度须在1-120位字符',
        'link_url.max'       => '跳转链接长度不能超过255',
        'sort.integer'       => '排序值不正确',
        'status.require'     => '请选择状态',
        'status.in'          => '状态值错误',
    ];

    public function sceneLists(): self
    {
        return $this->only(['id', 'position_id', 'title', 'status', 'page_no', 'page_size', 'sort_field', 'sort_order'])
            ->remove('id', 'require|checkAd')
            ->remove('position_id', 'require')
            ->remove('title', 'require|length')
            ->remove('status', 'require')
        ;
    }

    public function sceneDetail(): self
    {
        return $this->only(['id']);
    }
    public function sceneAdd(): self
    {
        return $this->only(['position_id', 'title', 'image', 'link_url', 'sort', 'start_time', 'end_time', 'status']);
    }
    public function sceneEdit(): self
    {
        return $this->only(['id', 'position_id', 'title', 'image', 'link_url', 'sort', 'start_time', 'end_time', 'status']);
    }
    public function sceneDelete(): self
    {
        return $this->only(['id']);
    }
    public function sceneUpdate(): self
    {
        return $this->only(['id', 'update_field', 'update_value']);
    }

    public function checkAd(mixed $value = null): bool|string
    {
        $ids = array_values(array_filter(array_map('intval', (array) $value)));
        if (empty($ids)) {
            return '参数缺失';
        }
        return CmsAd::whereIn('id', $ids)->count() === count($ids) ? true : '广告不存在';
    }
}
