<?php

declare(strict_types=1);

namespace app\common\validate\cms;

use app\common\enum\cms\CmsStatusEnum;
use app\common\model\cms\CmsTag;

/**
 * 内容标签验证器（对应 cms_tag 表）
 */
class CmsTagValidate extends \app\BaseValidate
{
    private const SORT_COLUMNS = ['id', 'name', 'sort', 'status', 'is_inline', 'create_time', 'update_time'];

    private const EDIT_COLUMNS = ['name', 'sort', 'status', 'is_inline'];

    protected $rule = [
        'id'           => 'require|checkTag',
        'name'         => 'require|length:1,60',
        'sort'         => 'integer|egt:0',
        'status'       => 'require|in:1,0',
        'is_inline'    => 'in:1,0',
        'update_field' => 'require',
        'update_value' => 'require',
    ];

    protected $message = [
        'id.require'          => '参数缺失',
        'name.require'        => '请填写标签名称',
        'name.length'         => '标签名称长度须在1-60位字符',
        'sort.integer'        => '排序值不正确',
        'sort.egt'            => '排序值不正确',
        'status.require'      => '请选择标签状态',
        'status.in'           => '标签状态值错误',
        'is_inline.in'        => '自动内联值错误',
        'update_field.require' => '字段不能为空',
        'update_value.require' => '字段不能为空',
    ];

    public function __construct()
    {
        parent::__construct();

        $this->rule['status']       = 'require|in:' . implode(',', CmsStatusEnum::values());
        $this->rule['sort_field']   = 'in:' . implode(',', self::SORT_COLUMNS);
        $this->rule['update_field'] = 'require|in:' . implode(',', self::EDIT_COLUMNS);
    }

    public function sceneLists(): self
    {
        return $this->only(['id', 'name', 'status', 'page_no', 'page_size', 'sort_field', 'sort_order'])
            ->remove('id', 'require|checkTag')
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
        return $this->only(['name', 'sort', 'status', 'is_inline']);
    }

    public function sceneEdit(): self
    {
        return $this->only(['id', 'name', 'sort', 'status', 'is_inline']);
    }

    public function sceneDelete(): self
    {
        return $this->only(['id']);
    }

    public function sceneUpdate(): self
    {
        return $this->only(['id', 'update_field', 'update_value']);
    }

    /**
     * 校验标签是否存在
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkTag(mixed $value = null): bool|string
    {
        $ids = array_values(array_filter(array_map('intval', (array) $value)));
        if (empty($ids)) {
            return '参数缺失';
        }

        $count = CmsTag::whereIn('id', $ids)->count();
        if ($count !== count($ids)) {
            return '标签不存在';
        }

        return true;
    }
}
