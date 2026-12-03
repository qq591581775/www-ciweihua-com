<?php

declare(strict_types=1);

namespace app\common\logic\cms;

use app\BaseLogic;
use app\common\exception\BusinessException;
use app\common\model\cms\CmsAgreementConsent;
use app\common\model\cms\CmsAgreementVersion;
use app\common\model\cms\CmsCategory;
use app\common\service\security\HtmlSanitizerService;

/**
 * 协议版本逻辑
 */
class CmsAgreementVersionLogic extends BaseLogic
{
    public const STATUS_PUBLISHED = 1;

    public const STATUS_DRAFT = 0;

    public const STATUS_ARCHIVED = 2;

    /**
     * 版本汇总
     *
     * @param int $categoryId
     * @return array
     */
    public static function stat(int $categoryId = 0): array
    {
        $query = CmsAgreementVersion::where([]);
        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        return [
            'total'     => (clone $query)->count(),
            'published' => (clone $query)->where('status', self::STATUS_PUBLISHED)->count(),
            'agreed'    => CmsAgreementConsent::when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))->count(),
        ];
    }

    /**
     * 版本列表（按新到旧）
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params = []): array
    {
        $categoryId = (int) ($params['category_id'] ?? 0);
        if ($categoryId <= 0) {
            throw new BusinessException('请选择协议');
        }

        [$pageNo, $pageSize] = $this->buildFrontParams($params);

        $count = CmsAgreementVersion::where('category_id', $categoryId)->count();
        $lists = CmsAgreementVersion::where('category_id', $categoryId)
            ->field('id,category_id,version,title,summary,effective_time,status,create_time,update_time')
            ->page($pageNo, $pageSize)
            ->order('effective_time', 'desc')
            ->order('id', 'desc')
            ->select()
            ->toArray();

        foreach ($lists as &$row) {
            $row['consent_count'] = CmsAgreementConsent::where('version_id', (int) $row['id'])->count();
        }
        unset($row);

        return [
            'count' => $count,
            'lists' => $lists,
        ];
    }

    /**
     * 版本详情（含正文）
     *
     * @param int $id
     * @return array
     */
    public function detail(int $id): array
    {
        $version = CmsAgreementVersion::findOrEmpty($id);
        if ($version->isEmpty()) {
            throw new BusinessException('协议版本不存在');
        }

        return $version->toArray();
    }

    /**
     * 取当前生效版本
     *
     * @param int $categoryId
     * @return array
     */
    public static function latestPublished(int $categoryId): array
    {
        return CmsAgreementVersion::where('category_id', $categoryId)
            ->where('status', self::STATUS_PUBLISHED)
            ->where('effective_time', '<=', date('Y-m-d H:i:s'))
            ->order('effective_time', 'desc')
            ->order('id', 'desc')
            ->findOrEmpty()
            ->toArray();
    }

    /**
     * 为历史协议补一个基线版本
     *
     * 版本表上线前已经存在的协议没有历史快照，首次读取时按当前正文生成 1.0，
     * 之后所有同意记录都能绑定到确定的版本。
     *
     * @param CmsCategory $category
     * @return array
     */
    public static function ensureBaseline(CmsCategory $category): array
    {
        $exists = CmsAgreementVersion::where('category_id', (int) $category->id)->findOrEmpty();
        if (!$exists->isEmpty()) {
            return $exists->toArray();
        }

        return self::createVersion($category, '1.0', (string) $category->content, (string) ($category->description ?? ''));
    }

    /**
     * 栏目正文变化时落新版本
     *
     * 只有正文实际不同才生成新版本；改名称、SEO、排序不会把历史刷成一堆无意义快照。
     *
     * @param CmsCategory $category
     * @return array|null 新版本或当前版本；正文为空且没有历史时返回 null
     */
    public static function syncFromCategory(CmsCategory $category): ?array
    {
        $content = HtmlSanitizerService::clean((string) $category->content);
        $latest  = CmsAgreementVersion::where('category_id', (int) $category->id)
            ->order('id', 'desc')
            ->findOrEmpty();

        if ($latest->isEmpty()) {
            return self::createVersion($category, '1.0', $content, (string) ($category->description ?? ''));
        }

        if (HtmlSanitizerService::clean((string) $latest->content) === $content) {
            return $latest->toArray();
        }

        return self::createVersion(
            $category,
            self::nextVersion((int) $category->id),
            $content,
            (string) ($category->description ?? '')
        );
    }

    /**
     * 生成下一个版本号
     *
     * 默认用秒级时间戳，能在后台一眼看出发布时间；同秒重复时追加序号。
     *
     * @param int $categoryId
     * @return string
     */
    private static function nextVersion(int $categoryId): string
    {
        $base = date('YmdHis');
        $version = $base;
        $i = 2;
        while (CmsAgreementVersion::where('category_id', $categoryId)->where('version', $version)->count() > 0) {
            $version = $base . '-' . $i;
            $i++;
        }

        return $version;
    }

    /**
     * 写入一条已发布版本
     *
     * @param CmsCategory $category
     * @param string      $version
     * @param string      $content
     * @param string      $summary
     * @return array
     */
    private static function createVersion(CmsCategory $category, string $version, string $content, string $summary): array
    {
        $row = CmsAgreementVersion::create([
            'category_id'    => (int) $category->id,
            'version'        => $version,
            'title'          => (string) $category->name,
            'summary'        => $summary,
            'content'        => $content,
            'effective_time' => date('Y-m-d H:i:s'),
            'status'         => self::STATUS_PUBLISHED,
        ]);

        return $row->toArray();
    }
}
