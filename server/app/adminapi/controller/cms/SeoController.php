<?php

declare(strict_types=1);

namespace app\adminapi\controller\cms;

use app\common\enum\cms\CmsArticleStatusEnum;
use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\enum\cms\CmsStatusEnum;
use app\common\model\cms\CmsArticle;
use app\common\model\cms\CmsCategory;
use app\common\service\cms\SeoSnapshotService;

/**
 * CMS SEO 快照控制器（后台：文章与协议页的「重建 SEO」按钮）
 */
class SeoController extends \app\BaseController
{
    /**
     * 快照汇总
     */
    public function stat()
    {
        $articles = CmsArticle::where('status', CmsArticleStatusEnum::PUBLISHED->value)
            ->where('publish_time', '<=', date('Y-m-d H:i:s'))
            ->count();
        $pages = CmsCategory::where('type', CmsCategoryTypeEnum::SINGLE->value)
            ->where('status', CmsStatusEnum::SHOW->value)
            ->count();
        $agreements = CmsCategory::where('type', CmsCategoryTypeEnum::AGREEMENT->value)
            ->where('status', CmsStatusEnum::SHOW->value)
            ->count();

        return $this->success([
            'articles'    => $articles,
            'pages'       => $pages,
            'agreements'  => $agreements,
            'sitemap'     => is_file(root_path() . 'public/web/sitemap.xml') ? 1 : 0,
            'last_build'  => is_file(root_path() . 'public/web/sitemap.xml')
                ? date('Y-m-d H:i:s', (int) filemtime(root_path() . 'public/web/sitemap.xml'))
                : '',
        ], '');
    }

    /**
     * 全量重建文章 / 单页 / 协议 / 频道列表（sitemap 由 Nuxt 构建期生成）
     */
    public function rebuild()
    {
        $result = SeoSnapshotService::rebuildAll();

        return $this->success($result, 'SEO 快照已重建', 1);
    }
}
