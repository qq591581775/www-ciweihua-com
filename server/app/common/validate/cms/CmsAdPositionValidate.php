<?php

declare(strict_types=1);

namespace app\common\validate\cms;

use app\common\model\cms\CmsAdPosition;

class CmsAdPositionValidate extends \app\BaseValidate
{
    protected $rule = [
        'id'     => 'require|checkPosition',
        'name'   => 'require|length:1,60',
        'code'   => 'require|length:1,60',
        'width'  => 'integer|egt:0',
        'height' => 'integer|egt:0',
        'sort'   => 'integer|egt:0',
        'status' => 'require|in:1,0',
    ];

    protected $message = [
        'id.require'    => '参数缺失',
        'name.require'  => '请填写广告位名称',
        'name.length'   => '广告位名称长度须在1-60位字符',
        'code.require'  => '请填写广告位标识',
        'code.length'   => '广告位标识长度须在1-60位字符',
        'width.integer' => '宽度值不正确',
        'height.integer' => '高度值不正确',
        'sort.integer'  => '排序值不正确',
        'status.require' => '请选择状态',
        'status.in'     => '状态值错误',
    ];

    public function sceneLists(): self
    {
        return $this->only(['id', 'name', 'code', 'status', 'page_no', 'page_size', 'sort_field', 'sort_order'])
            ->remove('id', 'require|checkPosition')
            ->remove('name', 'require|length')
            ->remove('code', 'require|length')
            ->remove('status', 'require')
        ;
    }

    public function sceneDetail(): self
    {
        return $this->only(['id']);
    }
    public function sceneAdd(): self
    {
        return $this->only(['name', 'code', 'width', 'height', 'sort', 'status']);
    }
    public function sceneEdit(): self
    {
        return $this->only(['id', 'name', 'code', 'width', 'height', 'sort', 'status']);
    }
    public function sceneDelete(): self
    {
        return $this->only(['id']);
    }

    public function checkPosition(mixed $value = null): bool|string
    {
        $ids = array_values(array_filter(array_map('intval', (array) $value)));
        if (empty($ids)) {
            return '参数缺失';
        }
        return CmsAdPosition::whereIn('id', $ids)->count() === count($ids) ? true : '广告位不存在';
    }
}
