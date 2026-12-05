<?php

declare(strict_types=1);

namespace app\common\validate\cms;

use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\enum\cms\CmsStatusEnum;
use app\common\model\cms\CmsCategory;

/**
 * 内容栏目验证器（对应 cms_category 表）
 */
class CmsCategoryValidate extends \app\BaseValidate
{
    /**
     * 列表可排序列
     */
    private const SORT_COLUMNS = ['id', 'pid', 'name', 'type', 'sort', 'status', 'remark', 'create_time', 'update_time'];

    /**
     * 单字段可更新列
     */
    private const EDIT_COLUMNS = ['name', 'sort', 'status', 'is_nav', 'remark'];

    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'            => 'require|checkCategory',
        'pid'           => 'integer|egt:0|checkParent',
        'name'          => 'require|length:1,90',
        'icon'          => 'max:32',
        'update_value'  => 'require',
        // type / status 的取值要在运行时拼自枚举（属性默认值只能是常量表达式），见 __construct
        'link_url'      => 'max:255',
        'slug'          => 'max:64',
        'image'         => 'max:128',
        'description'   => 'max:255',
        'seo_title'     => 'max:255',
        'seo_keywords'  => 'max:255',
        'seo_description' => 'max:255',
        'remark'        => 'max:255',
        'is_nav'        => 'in:0,1',
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'            => '参数缺失',
        'pid.integer'           => '上级栏目不正确',
        'pid.egt'               => '上级栏目不正确',
        'name.require'          => '请填写栏目名称',
        'name.length'           => '栏目名称长度须在1-90位字符',
        'type.require'          => '请选择栏目类型',
        'type.in'               => '栏目类型值错误',
        'sort.integer'          => '排序值不正确',
        'sort.egt'              => '排序值不正确',
        'status.require'        => '请选择栏目状态',
        'status.in'             => '栏目状态值错误',
        'link_url.requireIf'      => '链接栏目须填写链接地址',
        'link_url.max'          => '链接地址长度不能超过255',
        'slug.requireIf'        => '协议栏目须填写访问别名',
        'slug.max'              => '协议别名长度不能超过64',
        'slug.alphaDash'        => '协议别名只能包含字母、数字、下划线和短横线',
        'slug.checkSlug'        => '协议别名已被占用',
        'image.max'             => '栏目图片地址过长',
        'description.max'       => '栏目描述长度不能超过255',
        'seo_title.max'         => 'SEO标题长度不能超过255',
        'seo_keywords.max'      => 'SEO关键词长度不能超过255',
        'seo_description.max'   => 'SEO描述长度不能超过255',
        'remark.max'            => '备注长度不能超过255',
        'sort_field.in'         => '排序字段不正确',
        'update_field.require'  => '字段不能为空',
        'update_field.in'       => '非法字段',
        'update_value.require'  => '字段不能为空',
        'is_nav.in'             => '是否显示在头部菜单取值错误',
    ];

    /**
     * 构造函数：拼出依赖枚举与列白名单的规则
     */
    public function __construct()
    {
        parent::__construct();

        $this->rule['type']         = 'require|in:' . implode(',', CmsCategoryTypeEnum::values());
        $this->rule['status']       = 'require|in:' . implode(',', CmsStatusEnum::values());
        $this->rule['sort_field']   = 'in:' . implode(',', self::SORT_COLUMNS);
        $this->rule['update_field'] = 'require|in:' . implode(',', self::EDIT_COLUMNS);
    }

    /**
     * 列表场景
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only(['id', 'pid', 'name', 'type', 'status', 'remark', 'sort_min', 'sort_max', 'create_time_start', 'create_time_end', 'update_time_start', 'update_time_end', 'page_no', 'page_size', 'sort_field', 'sort_order'])
            ->remove('id', 'require|checkCategory')
            // name / remark 在这里是搜索关键词，长度上限只约束「写入」，筛得再长也不该被拦下
            ->remove('name', 'require|length')
            ->remove('remark', 'max')
            ->remove('type', 'require')
            ->remove('status', 'require')
            ->remove('pid', 'egt:0|checkParent')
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
     * 新增场景
     *
     * @return self
     */
    public function sceneAdd(): self
    {
        return $this->only(['pid', 'name', 'icon', 'type', 'image', 'description', 'link_url', 'slug', 'content', 'seo_title', 'seo_keywords', 'seo_description', 'sort', 'status', 'is_nav', 'page_limit', 'remark'])
            ->append('link_url', $this->linkUrlRule())
            ->append('slug', $this->slugRule())
        ;
    }

    /**
     * 编辑场景
     *
     * @return self
     */
    public function sceneEdit(): self
    {
        return $this->only(['id', 'pid', 'name', 'icon', 'type', 'image', 'description', 'link_url', 'slug', 'content', 'seo_title', 'seo_keywords', 'seo_description', 'sort', 'status', 'is_nav', 'page_limit', 'remark'])
            ->append('link_url', $this->linkUrlRule())
            ->append('slug', $this->slugRule())
        ;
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
     * 单字段更新场景
     *
     * @return self
     */
    public function sceneUpdate(): self
    {
        return $this->only(['id', 'update_field', 'update_value'])
            ->append('update_value', 'checkUpdateValue')
        ;
    }

    /**
     * 校验栏目是否存在
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkCategory(mixed $value = null): bool|string
    {
        $ids = array_values(array_filter(array_map('intval', (array) $value)));
        if (empty($ids)) {
            return '参数缺失';
        }

        $count = CmsCategory::whereIn('id', $ids)->count();
        if ($count !== count($ids)) {
            return '栏目不存在';
        }

        return true;
    }

    /**
     * 校验上级栏目存在（pid=0 是顶级，不用查）
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkParent(mixed $value = null): bool|string
    {
        $pid = (int) $value;
        if ($pid <= 0) {
            return true;
        }

        return CmsCategory::where('id', $pid)->findOrEmpty()->isEmpty() ? '上级栏目不存在' : true;
    }

    /**
     * 链接栏目的规则串（add / edit 场景共用）
     *
     * requireIf 打头是必须的：think-validate 对空值只跑 require 系规则，
     * 光挂 checkLinkUrl 的话「外链没填地址」永远校验不到。取值判据来自枚举，不写死数字。
     *
     * @return string
     */
    private function linkUrlRule(): string
    {
        return 'requireIf:type,' . CmsCategoryTypeEnum::LINK->value . '|checkLinkUrl';
    }

    /**
     * 协议栏目别名的规则串（add / edit 场景共用）
     *
     * @return string
     */
    private function slugRule(): string
    {
        return 'requireIf:type,' . CmsCategoryTypeEnum::AGREEMENT->value . '|alphaDash|checkSlug';
    }

    /**
     * 协议别名唯一：同一别名只能被一个协议栏目占用
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkSlug(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        $slug = strtolower(trim((string) $value));
        if ('' === $slug) {
            return true;
        }

        $query = CmsCategory::where('slug', $slug);
        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? '协议别名已被占用' : true;
    }

    /**
     * 链接栏目必须填地址
     *
     * 类型判据来自 CmsCategoryTypeEnum，不写死数字：枚举调整取值时这里跟着走。
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkLinkUrl(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        $isLink = CmsCategoryTypeEnum::LINK->value === (string) ($data['type'] ?? '');

        return $isLink && '' === trim((string) $value) ? '链接栏目须填写链接地址' : true;
    }

    /**
     * 按 update_field 套对应列的取值规则
     *
     * 规则只能走 sceneUpdate 里的 append：框架 check() 先取规则快照再执行场景方法，
     * 直接给 $this->rule 赋值不生效（与 UserGroupValidate 同一写法）。
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkUpdateValue(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        $field = (string) ($data['update_field'] ?? '');
        $value = is_array($value) ? ($value[0] ?? '') : $value;

        $length = mb_strlen(trim((string) $value));

        return match ($field) {
            'name' => $length >= 1 && $length <= 90 ? true : '栏目名称长度须在1-90位字符',
            'sort' => (false !== filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]))
                ? true
                : '排序值不正确',
            'status' => in_array((int) $value, CmsStatusEnum::values(), true)
                ? true
                : '栏目状态值错误',
            'is_nav' => in_array((int) $value, [0, 1], true)
                ? true
                : '是否显示在头部菜单取值错误',
            'remark' => mb_strlen((string) $value) <= 255 ? true : '备注长度不能超过255',
            default => '非法字段',
        };
    }
}
