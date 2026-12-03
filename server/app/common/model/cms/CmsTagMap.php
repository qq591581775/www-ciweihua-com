<?php

declare(strict_types=1);

namespace app\common\model\cms;

/**
 * 文章与标签的关联模型（中间表 cms_tag_map）
 *
 * 只存 article_id 与 tag_id，无自增主键、无时间戳。
 * 通过 CmsArticle::tags() / CmsTag::articles() 的 belongsToMany 访问。
 *
 * @property int $article_id 文章ID
 * @property int $tag_id     标签ID
 */
class CmsTagMap extends \app\BaseModel
{
    // 不使用自动时间戳
    protected $autoWriteTimestamp = false;
}
