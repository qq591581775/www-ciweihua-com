<?php

declare(strict_types=1);

namespace app\common\model\cms;

/**
 * 文章正文模型（cms_content）
 *
 * 正文从 cms_article 里拆出来单独存放：文章表只留列表与详情页头部要用的短字段，
 * 避免 mediumtext 正文把表撑大、拖慢列表查询与 count。
 * 一篇文章对应一条正文，主键直接是 article_id，不做自增。
 *
 * @property int    $article_id 文章ID
 * @property string $content    文章正文
 */
class CmsContent extends \app\BaseModel
{
    // 主键由文章ID 指定，不是自增列
    protected $pk      = 'article_id';
    protected $autoInc = false;

    /**
     * 写入或更新正文
     *
     * @param int    $articleId
     * @param string $content 已清洗过的正文
     * @return void
     */
    public static function saveContent(int $articleId, string $content): void
    {
        $row = self::findOrEmpty($articleId);
        if ($row->isEmpty()) {
            self::create(['article_id' => $articleId, 'content' => $content]);

            return;
        }

        $row->save(['content' => $content]);
    }
}
