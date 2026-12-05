<?php

declare(strict_types=1);

namespace app\common\logic\cms;

use app\BaseLogic;
use app\common\enum\cms\CmsStatusEnum;
use app\common\exception\BusinessException;
use app\common\model\cms\CmsTagMap;
use app\common\model\cms\CmsTag;
use app\common\service\cms\CmsFrontPathService;

/**
 * 内容标签逻辑
 */
class CmsTagLogic extends BaseLogic
{
    protected const APPEND_FIELDS = ['status_desc', 'status_color'];

    /**
     * 标签汇总
     *
     * @return array
     */
    public static function stat(): array
    {
        return [
            'total' => CmsTag::count(),
            'show'  => CmsTag::where('status', CmsStatusEnum::SHOW->value)->count(),
            'inline' => CmsTag::where('is_inline', 1)->count(),
        ];
    }

    /**
     * 标签列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params = []): array
    {
        $where = $this->buildWhere($params, [
            'id'     => 'int',
            'name'   => 'like',
            'status'    => 'int',
            'is_inline' => 'int',
        ]);

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = CmsTag::where($where)->count();
        $lists = CmsTag::where($where)
            ->append(self::APPEND_FIELDS)
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->select()
            ->toArray()
        ;

        foreach ($lists as &$item) {
            $item['front_path'] = CmsFrontPathService::tag($item);
        }
        unset($item);

        return [
            'lists' => $lists,
            'count' => $count,
        ];
    }

    /**
     * 全部可用标签（下拉选择）
     *
     * @return array
     */
    public static function all(): array
    {
        return CmsTag::where('status', CmsStatusEnum::SHOW->value)
            ->field('id,name')
            ->order(['sort' => 'asc', 'id' => 'asc'])
            ->select()
            ->toArray()
        ;
    }

    /**
     * 前台标签云（带已发布且栏目可见的文章数，0 篇的标签不展示）
     *
     * @return array
     */
    public static function frontList(): array
    {
        $tags = CmsTag::where('status', CmsStatusEnum::SHOW->value)
            ->field('id,name')
            ->order(['sort' => 'asc', 'id' => 'asc'])
            ->select()
            ->toArray()
        ;

        if (empty($tags)) {
            return [];
        }

        $counts = CmsTagMap::alias('at')
            ->join('cms_article a', 'a.id = at.article_id')
            ->join('cms_category c', 'c.id = a.cid')
            ->whereIn('at.tag_id', array_column($tags, 'id'))
            ->where('a.status', CmsStatusEnum::SHOW->value)
            ->where('c.status', CmsStatusEnum::SHOW->value)
            ->field('at.tag_id, COUNT(*) AS num')
            ->group('at.tag_id')
            ->select()
            ->column('num', 'tag_id')
        ;

        $result = [];
        foreach ($tags as $tag) {
            $num = (int) ($counts[$tag['id']] ?? 0);
            if ($num > 0) {
                $tag['article_count'] = $num;
                $result[]             = $tag;
            }
        }

        return $result;
    }

    /**
     * 标签详情
     *
     * @param int $id
     * @return array
     */
    public static function detail(int $id): array
    {
        $tag = CmsTag::findOrEmpty($id);
        if ($tag->isEmpty()) {
            throw new BusinessException('标签不存在');
        }

        return $tag->append(self::APPEND_FIELDS)->toArray();
    }

    /**
     * 新增标签
     *
     * @param array $params
     * @return array
     */
    public static function add(array $params): array
    {
        $name = trim((string) $params['name']);
        if (CmsTag::where('name', $name)->count() > 0) {
            throw new BusinessException('标签名称已存在');
        }

        $tag = CmsTag::create([
            'name'      => $name,
            'sort'      => (int) ($params['sort'] ?? 0),
            'status'    => (int) ($params['status'] ?? CmsStatusEnum::SHOW->value),
            'is_inline' => (int) ($params['is_inline'] ?? 1),
        ]);

        return ['id' => (int) $tag->id];
    }

    /**
     * 编辑标签
     *
     * @param array $params
     * @return bool
     */
    public static function edit(array $params): bool
    {
        $tag = CmsTag::findOrEmpty((int) $params['id']);
        if ($tag->isEmpty()) {
            throw new BusinessException('标签不存在');
        }

        $name = trim((string) $params['name']);
        if (CmsTag::where('name', $name)->where('id', '<>', (int) $params['id'])->count() > 0) {
            throw new BusinessException('标签名称已存在');
        }

        $tag->save([
            'name'      => $name,
            'sort'      => (int) ($params['sort'] ?? 0),
            'status'    => (int) ($params['status'] ?? CmsStatusEnum::SHOW->value),
            'is_inline' => (int) ($params['is_inline'] ?? 1),
        ]);

        return true;
    }

    /**
     * 删除标签
     *
     * 标签是被文章引用的字典，删标签时连带清理关联表：不删文章本身。
     *
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) $params['id'])));

        CmsTagMap::whereIn('tag_id', $ids)->delete();
        CmsTag::destroy($ids);

        return true;
    }

    /**
     * 单字段更新（名称、排序、状态）
     *
     * @param array $params
     * @return bool
     */
    public static function update(array $params): bool
    {
        $tag = CmsTag::findOrEmpty((int) $params['id']);
        if ($tag->isEmpty()) {
            throw new BusinessException('标签不存在');
        }

        $field = (string) $params['update_field'];
        $value = $params['update_value'];

        if ('name' === $field) {
            $value = trim((string) $value);
            if (CmsTag::where('name', $value)->where('id', '<>', (int) $params['id'])->count() > 0) {
                throw new BusinessException('标签名称已存在');
            }
        } elseif (in_array($field, ['sort', 'status', 'is_inline'], true)) {
            $value = (int) $value;
        } else {
            throw new BusinessException('不支持的字段');
        }

        $tag->save([$field => $value]);

        return true;
    }

    /**
     * 同步文章标签关联（先删后插）
     *
     * @param int   $articleId 文章ID
     * @param array $tagIds    标签ID数组
     * @return void
     */
    public static function syncArticleTags(int $articleId, array $tagIds): void
    {
        $tagIds = array_values(array_unique(array_filter(array_map('intval', $tagIds))));

        CmsTagMap::where('article_id', $articleId)->delete();

        if (!empty($tagIds)) {
            $rows = array_map(fn ($tid) => ['article_id' => $articleId, 'tag_id' => $tid], $tagIds);
            CmsTagMap::insertAll($rows);
        }
    }

    /**
     * 获取文章的标签列表
     *
     * @param int $articleId
     * @return array
     */
    public static function tagsByArticle(int $articleId): array
    {
        return CmsTag::alias('t')
            ->join('cms_tag_map at', 'at.tag_id = t.id')
            ->where('at.article_id', $articleId)
            ->field('t.id,t.name,t.status,t.is_inline')
            ->order(['t.sort' => 'asc', 't.id' => 'asc'])
            ->select()
            ->toArray()
        ;
    }

    /**
     * 前台可见的文章标签（隐藏标签既不展示，也不参与自动内联）
     *
     * @param int $articleId
     * @return array
     */
    public static function frontTagsByArticle(int $articleId): array
    {
        $tags = array_filter(
            self::tagsByArticle($articleId),
            fn (array $tag): bool => CmsStatusEnum::SHOW->value === (int) ($tag['status'] ?? 0)
        );

        return array_values(array_map(
            fn (array $tag): array => [
                'id'        => (int) $tag['id'],
                'name'      => (string) $tag['name'],
                'is_inline' => (int) ($tag['is_inline'] ?? 0),
            ],
            $tags
        ));
    }

    /**
     * 把正文里命中的标签关键词改成内链，每个关键词每篇文章只链一次
     *
     * 只在纯文本节点里替换，已有 <a>、<code>、<script>、<style> 内部一律跳过；
     * 命中冲突时优先长词（“产品中心”不会先被“产品”截走）。
     *
     * @param string $content  富文本正文
     * @param array  $tags     前台可见标签（含 name / is_inline）
     * @param string $terminal web / wap
     * @return string
     */
    public static function inlineArticleContent(string $content, array $tags, string $terminal = 'web'): string
    {
        $keywords = [];
        foreach ($tags as $tag) {
            $name = trim((string) ($tag['name'] ?? ''));
            if ('' === $name || mb_strlen($name) < 2 || 1 !== (int) ($tag['is_inline'] ?? 0)) {
                continue;
            }
            $keywords[$name] = [
                'name' => $name,
                'url'  => self::tagUrl((int) ($tag['id'] ?? 0), $terminal),
            ];
        }
        if (empty($keywords)) {
            return $content;
        }

        $parts = preg_split('/(<[^>]+>)/u', $content, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if (false === $parts) {
            return $content;
        }

        $skipTags  = ['a', 'code', 'pre', 'script', 'style'];
        $skipDepth = 0;
        $used      = [];
        $out       = '';

        foreach ($parts as $part) {
            if (preg_match('/^<\s*(\/?)\s*([a-zA-Z0-9]+)/', $part, $matches)) {
                $name = strtolower($matches[2]);
                if (in_array($name, $skipTags, true)) {
                    if ('/' === $matches[1]) {
                        $skipDepth = max(0, $skipDepth - 1);
                    } elseif (!str_ends_with(rtrim($part), '/>')) {
                        ++$skipDepth;
                    }
                }
                $out .= $part;
                continue;
            }

            if ($skipDepth > 0) {
                $out .= $part;
                continue;
            }

            $rest = $part;
            while ('' !== $rest) {
                $hit     = null;
                $hitPos  = null;
                $hitLen  = 0;
                foreach ($keywords as $name => $keyword) {
                    if (isset($used[$name])) {
                        continue;
                    }
                    $pos = mb_strpos($rest, $name);
                    if (false === $pos) {
                        continue;
                    }
                    $len = mb_strlen($name);
                    if (null === $hitPos || $pos < $hitPos || ($pos === $hitPos && $len > $hitLen)) {
                        $hit    = $keyword;
                        $hitPos = $pos;
                        $hitLen = $len;
                    }
                }
                if (null === $hit || null === $hitPos) {
                    $out .= $rest;
                    break;
                }

                $out .= mb_substr($rest, 0, $hitPos);
                $out .= sprintf(
                    '<a class="cms-inline-link" href="%s" target="_blank" rel="noopener" title="查看与「%s」相关的内容">%s</a>',
                    htmlspecialchars($hit['url'], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    htmlspecialchars($hit['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    htmlspecialchars($hit['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8')
                );
                $used[$hit['name']] = true;
                $rest = mb_substr($rest, $hitPos + $hitLen);
            }
        }

        return $out;
    }

    /**
     * 标签在终端里的列表地址
     *
     * @param int    $tagId
     * @param string $terminal
     * @return string
     */
    private static function tagUrl(int $tagId, string $terminal): string
    {
        return 'wap' === $terminal
            ? '/wap/pages/news/index?tag_id=' . $tagId
            : '/web/news?tag_id=' . $tagId;
    }
}
