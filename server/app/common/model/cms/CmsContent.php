<?php

declare(strict_types=1);

namespace app\common\model\cms;

/**
 * 通用内容正文模型（cms_content）
 *
 * 正文单独成表：文章表、栏目表都只存 cms_content.id（content_id），
 * 正文的 mediumtext 不参与列表查询与 count，文章表也不会被正文撑大。
 * 单页栏目与协议页同样引用这张表，一个内容 ID 就能同时服务文章和栏目。
 *
 * @property int    $id      内容ID
 * @property string $content 正文
 */
class CmsContent extends \app\BaseModel
{
    /**
     * 保存正文，返回内容ID
     *
     * @param string $content 已清洗过的正文
     * @param int    $id      已有内容ID，传 0 表示新建
     * @return int
     */
    public static function saveContent(string $content, int $id = 0): int
    {
        if ($id > 0) {
            $row = self::findOrEmpty($id);
            if (!$row->isEmpty()) {
                $row->save(['content' => $content]);

                return $id;
            }
        }

        $row = self::create(['content' => $content]);

        return (int) $row->id;
    }

    /**
     * 读取正文
     *
     * @param int $id 内容ID
     * @return string
     */
    public static function contentOf(int $id): string
    {
        if ($id <= 0) {
            return '';
        }

        return (string) (self::where('id', $id)->value('content') ?? '');
    }

    /**
     * 按内容ID批量删除
     *
     * @param array $ids
     * @return void
     */
    public static function removeByIds(array $ids): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!empty($ids)) {
            self::destroy($ids);
        }
    }
}