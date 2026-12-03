<?php

declare(strict_types=1);

namespace app\common\model\cms;

use app\common\enum\cms\CmsArticleStatusEnum;

/**
 * 内容文章模型
 *
 * 写入方只有平台后台，所以表上没有投稿人与审核列：没有写入方的字段会一直空转，
 * 后台还要为它做筛选与展示。将来开放用户投稿时，连同 audit_status / audit_remark
 * 一起补，一次改完。
 *
 * @property int         $id            主键
 * @property int         $cid           所属栏目ID
 * @property string      $title         文章标题
 * @property string|null $slug          前台访问别名
 * @property string      $description   文章简介
 * @property string      $image         文章配图
 * @property string|null $content       文章正文
 * @property string      $author        作者
 * @property string      $link_url      跳转链接
 * @property int         $is_top        是否置顶: [1=是 0=否]
 * @property int         $is_recommend  是否推荐: [1=是 0=否]
 * @property string      $seo_title     SEO标题
 * @property string      $seo_keywords  SEO关键词
 * @property string      $seo_description SEO描述
 * @property int         $is_comment    是否允许评论: [1=是 0=否]
 * @property string|null $publish_time  发布时间
 * @property int         $click_virtual 虚拟浏览量
 * @property int         $click_actual  实际浏览量
 * @property int         $sort          排序
 * @property int         $status        状态: [0=隐藏 1=已发布 2=草稿 3=定时发布]
 * @property string      $create_time   创建时间
 * @property string      $update_time   更新时间
 */
class CmsArticle extends \app\BaseModel
{

    /**
     * 所属栏目
     *
     * @return \think\model\relation\BelongsTo
     */
    public function category()
    {
        return $this->belongsTo(CmsCategory::class, 'cid', 'id');
    }

    /**
     * 文章下的评论
     *
     * @return \think\model\relation\HasMany
     */
    public function comments()
    {
        return $this->hasMany(CmsComment::class, 'article_id', 'id');
    }

    /**
     * 文章的标签（多对多）
     *
     * @return \think\model\relation\BelongsToMany
     */
    public function tags()
    {
        return $this->belongsToMany(CmsTag::class, CmsArticleTag::class, 'tag_id', 'article_id');
    }

    /**
     * 获取显示状态描述
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return isset($data['status']) ? CmsArticleStatusEnum::from((int) $data['status'])->desc() : '';
    }

    /**
     * 获取显示状态配色档位
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getStatusColorAttr(mixed $value = null, array $data = []): string
    {
        return CmsArticleStatusEnum::from((int) ($data['status'] ?? CmsArticleStatusEnum::HIDDEN->value))->color();
    }
}
