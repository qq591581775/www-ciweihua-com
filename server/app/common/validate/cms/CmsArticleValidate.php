<?php

declare(strict_types=1);

namespace app\common\validate\cms;

use app\common\enum\cms\CmsArticleStatusEnum;
use app\common\enum\YesNoEnum;
use app\common\model\cms\CmsArticle;
use app\common\model\cms\CmsCategory;

/**
 * 内容文章验证器（对应 cms_article 表）
 */
class CmsArticleValidate extends \app\BaseValidate
{
    /**
     * 列表可排序列
     */
    private const SORT_COLUMNS = ['id', 'cid', 'title', 'author', 'sort', 'status', 'publish_time', 'click_virtual', 'click_actual', 'create_time', 'update_time'];

    /**
     * 单字段可更新列（行内直接改的那几栏：标题、开关、排序、虚拟浏览量）
     */
    private const EDIT_COLUMNS = ['title', 'sort', 'status', 'is_top', 'is_recommend', 'is_comment', 'click_virtual'];

    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'            => 'require|checkArticle',
        'cid'           => 'require|integer|egt:1|checkCategory',
        'title'         => 'require|length:1,255',
        'author'        => 'max:60',
        'image'         => 'max:128',
        'description'   => 'max:255',
        'link_url'      => 'max:255',
        'seo_title'     => 'max:255',
        'seo_keywords'  => 'max:255',
        'seo_description' => 'max:255',
        'publish_time'  => 'checkPublishTime',
        'publish_now'   => 'in:0,1',
        'update_value'  => 'require',
        // status / is_top 之类的取值规则在运行时拼自枚举，见 __construct
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'            => '参数缺失',
        'cid.require'           => '请选择所属栏目',
        'cid.integer'           => '所属栏目不正确',
        'cid.egt'               => '请选择所属栏目',
        'title.require'         => '请填写文章标题',
        'title.length'          => '文章标题长度须在1-255位字符',
        'author.max'            => '作者长度不能超过60',
        'image.max'             => '文章配图地址过长',
        'description.max'       => '文章简介长度不能超过255',
        'link_url.max'          => '跳转链接长度不能超过255',
        'seo_title.max'         => 'SEO标题长度不能超过255',
        'seo_keywords.max'      => 'SEO关键词长度不能超过255',
        'seo_description.max'   => 'SEO描述长度不能超过255',
        'status.require'        => '请选择文章状态',
        'status.in'             => '文章状态值错误',
        'publish_time.date'     => '发布时间格式不正确',
        'click_virtual.integer' => '虚拟浏览量不正确',
        'click_virtual.egt'     => '虚拟浏览量不能为负数',
        'click_actual.integer'  => '实际浏览量不正确',
        'click_actual.egt'      => '实际浏览量不能为负数',
        'sort.integer'          => '排序值不正确',
        'sort.egt'              => '排序值不正确',
        'sort_field.in'         => '排序字段不正确',
        'update_field.require'  => '字段不能为空',
        'update_field.in'       => '非法字段',
        'update_value.require'  => '字段不能为空',
    ];

    /**
     * 构造函数：拼出依赖枚举与列白名单的规则
     */
    public function __construct()
    {
        parent::__construct();

        $yesNo = implode(',', YesNoEnum::values());

        $this->rule['status']        = 'require|in:' . implode(',', CmsArticleStatusEnum::values());
        $this->rule['is_top']        = 'in:' . $yesNo;
        $this->rule['is_recommend']  = 'in:' . $yesNo;
        $this->rule['is_comment']    = 'in:' . $yesNo;
        $this->rule['click_virtual'] = 'integer|egt:0';
        $this->rule['click_actual']  = 'integer|egt:0';
        $this->rule['sort']          = 'integer|egt:0';
        $this->rule['sort_field']    = 'in:' . implode(',', self::SORT_COLUMNS);
        $this->rule['update_field']  = 'require|in:' . implode(',', self::EDIT_COLUMNS);
    }

    /**
     * 列表场景
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only(['id', 'cid', 'title', 'author', 'status', 'is_top', 'is_recommend', 'sort_min', 'sort_max', 'publish_time_start', 'publish_time_end', 'create_time_start', 'create_time_end', 'update_time_start', 'update_time_end', 'page_no', 'page_size', 'sort_field', 'sort_order'])
            ->remove('id', 'require|checkArticle')
            ->remove('cid', 'require|integer|egt:1|checkCategory')
            // title / author 在这里是搜索关键词，长度上限只约束「写入」，筛得再长也不该被拦下
            ->remove('title', 'require|length')
            ->remove('author', 'max')
            ->remove('status', 'require')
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
        return $this->only(['cid', 'title', 'description', 'image', 'content', 'author', 'link_url', 'is_top', 'is_recommend', 'seo_title', 'seo_keywords', 'seo_description', 'is_comment', 'publish_time', 'click_virtual', 'sort', 'status']);
    }

    /**
     * 编辑场景
     *
     * @return self
     */
    public function sceneEdit(): self
    {
        return $this->only(['id', 'cid', 'title', 'description', 'image', 'content', 'author', 'link_url', 'is_top', 'is_recommend', 'seo_title', 'seo_keywords', 'seo_description', 'is_comment', 'publish_time', 'click_virtual', 'sort', 'status']);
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
        return $this->only(['id', 'update_field', 'update_value', 'publish_now'])
            ->append('update_value', 'checkUpdateValue')
        ;
    }

    /**
     * 校验文章是否存在
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkArticle(mixed $value = null): bool|string
    {
        $ids = array_values(array_filter(array_map('intval', (array) $value)));
        if (empty($ids)) {
            return '参数缺失';
        }

        $count = CmsArticle::whereIn('id', $ids)->count();
        if ($count !== count($ids)) {
            return '文章不存在';
        }

        return true;
    }

    /**
     * 校验发布时间
     *
     * 空值放过：Logic 会把没填的落当前时间；非空但认不出来的才拦，
     * 否则前端传个 'undefined' 也能落进日期列，前台列表按时间排序就乱了。
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkPublishTime(mixed $value = null): bool|string
    {
        $value = trim((string) $value);

        if ('' === $value) {
            return true;
        }

        return false === strtotime($value) ? '发布时间格式不正确' : true;
    }

    /**
     * 校验所属栏目存在
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkCategory(mixed $value = null): bool|string
    {
        return CmsCategory::where('id', (int) $value)->findOrEmpty()->isEmpty() ? '所属栏目不存在' : true;
    }

    /**
     * 按 update_field 套对应列的取值规则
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
            'title' => $length >= 1 && $length <= 255 ? true : '文章标题长度须在1-255位字符',
            'sort' => (false !== filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]))
                ? true
                : '排序值不正确',
            'click_virtual' => (false !== filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]))
                ? true
                : '虚拟浏览量不正确',
            'status' => in_array((int) $value, CmsArticleStatusEnum::values(), true)
                ? true
                : '文章状态值错误',
            'is_top', 'is_recommend', 'is_comment' => in_array((int) $value, YesNoEnum::values(), true)
                ? true
                : '取值只能是 0 或 1',
            default => '非法字段',
        };
    }
}
