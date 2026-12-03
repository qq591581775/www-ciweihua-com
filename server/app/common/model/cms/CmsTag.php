<?php

declare(strict_types=1);

namespace app\common\model\cms;

use app\common\enum\cms\CmsStatusEnum;

/**
 * 内容标签模型
 *
 * 标签与文章多对多：一篇文章可挂多个标签，一个标签可被多篇文章引用。
 * 关联表 cms_article_tag 只存 article_id 与 tag_id，不设自增主键。
 *
 * @property int    $id          主键
 * @property string $name        标签名称
 * @property int    $sort        排序
 * @property int    $status      状态: [1=显示 0=隐藏]
 * @property int    $is_inline   是否参与正文自动内联: [1=是 0=否]
 * @property string $create_time 创建时间
 * @property string $update_time 更新时间
 */
class CmsTag extends \app\BaseModel
{
    /**
     * 标签下的文章（多对多）
     *
     * @return \think\model\relation\BelongsToMany
     */
    public function articles()
    {
        return $this->belongsToMany(CmsArticle::class, CmsArticleTag::class, 'article_id', 'tag_id');
    }

    /**
     * 获取状态描述
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return isset($data['status']) ? CmsStatusEnum::from((int) $data['status'])->desc() : '';
    }

    /**
     * 获取状态配色档位
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getStatusColorAttr(mixed $value = null, array $data = []): string
    {
        return CmsStatusEnum::from((int) ($data['status'] ?? CmsStatusEnum::HIDDEN->value))->color();
    }
}
