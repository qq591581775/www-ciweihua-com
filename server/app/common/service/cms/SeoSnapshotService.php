<?php

declare(strict_types=1);

namespace app\common\service\cms;

use app\common\enum\cms\CmsArticleStatusEnum;
use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\enum\cms\CmsStatusEnum;
use app\common\logic\cms\CmsArticleLogic;
use app\common\logic\cms\CmsCategoryLogic;
use app\common\model\cms\CmsArticle;
use app\common\model\cms\CmsCategory;
use app\common\service\security\HtmlSanitizerService;

/**
 * CMS 静态 SEO 快照
 *
 * web 端是 Nuxt generate 出来的纯 SPA 壳，爬虫拿不到正文。这里不引入常驻 Node SSR，
 * 而是用现有 200.html 当壳，按已发布内容生成 /{频道}/{id}/index.html，
 * 把标题、描述、canonical、OG、JSON-LD 与正文写进首屏 HTML；Nuxt 启动后会替换 #__nuxt，
 * 正常用户看到的是同一套页面，搜索引擎与无 JS 环境也能读到内容。
 */
class SeoSnapshotService
{
    /**
     * 文章频道与目录的映射
     */
    private const CHANNEL_PATHS = [
        CmsCategoryTypeEnum::PRODUCT->value  => 'products',
        CmsCategoryTypeEnum::SERVICE->value  => 'services',
        CmsCategoryTypeEnum::ACTIVITY->value => 'events',
        CmsCategoryTypeEnum::CASE->value     => 'cases',
    ];

    /**
     * SPA 壳内容（一次读取，批量生成时不用反复读盘）
     *
     * @var string|null
     */
    private static ?string $shell = null;

    /**
     * 全量重建：文章详情、单页、协议快照（频道列表与 sitemap 由 Nuxt 构建期生成）
     *
     * @return array
     */
    public static function rebuildAll(): array
    {
        CmsArticleLogic::publishDue();

        $result = [
            'articles' => 0,
            'pages'    => 0,
            'agreements' => 0,
            'lists'    => 0,
            'sitemap'  => 0,
            'errors'   => [],
        ];

        $articles = CmsArticle::with(['category' => fn ($q) => $q->field('id,type,status')])
            ->where('status', CmsArticleStatusEnum::PUBLISHED->value)
            ->where('publish_time', '<=', date('Y-m-d H:i:s'))
            ->field('id,cid,title,slug,update_time,publish_time')
            ->select();

        $validArticleIds = [];
        foreach ($articles as $article) {
            $type = (CmsCategoryTypeEnum::fromValue($article->category->type ?? '') ?? CmsCategoryTypeEnum::NORMAL)->value;
            $slug = (string) ($article->slug ?? '');
            $path = self::articlePath((int) $article->id, $type, $slug);
            // 先用数据库可见状态登记有效路径，再尝试写快照。写失败（如目录权限）时
            // 不能把这些路径当成失效，否则 cleanupStale 会把整套快照误删。
            if ($article->category && CmsStatusEnum::SHOW->value === (int) $article->category->status) {
                $validArticleIds[$path] = (int) $article->id;
            }
            if (self::writeArticle((int) $article->id, $type, $slug)) {
                $result['articles']++;
            }
        }

        $pages = CmsCategory::where('type', CmsCategoryTypeEnum::SINGLE->value)
            ->where('status', CmsStatusEnum::SHOW->value)
            ->field('id,name,slug,update_time')
            ->select();
        $validPageIds = [];
        foreach ($pages as $page) {
            $validPageIds[(int) $page->id] = true;
            if (self::writePage((int) $page->id)) {
                $result['pages']++;
            }
        }

        $agreements = CmsCategory::where('type', CmsCategoryTypeEnum::AGREEMENT->value)
            ->where('status', CmsStatusEnum::SHOW->value)
            ->field('id,name,slug,update_time')
            ->select();
        $validSlugs = [];
        foreach ($agreements as $agreement) {
            $validSlugs[(string) $agreement->slug] = true;
            if (self::writeAgreement((string) $agreement->slug)) {
                $result['agreements']++;
            }
        }

        // 频道列表页由 Nuxt 构建期生成，后端不再覆盖 /news、/products 等页面；
        // 这里只生成文章详情快照，并清理已下线文章留下的旧目录。
        $result['lists'] = 0;

        self::cleanupStale($validArticleIds, $validPageIds, $validSlugs);
        // 旧单数频道由 Nginx 301 处理，不再删除 public/web 下的 301 兜底页；
        // sitemap 与 robots 由 Nuxt 在构建期唯一生成，后端不再双写。
        $result['sitemap'] = 0;

        return $result;
    }

    /**
     * 同步一篇文章（新增 / 编辑 / 发布 / 下线 / 删除后调用）
     *
     * @param int $id
     * @return bool
     */
    public static function syncArticle(int $id): bool
    {
        $article = CmsArticle::with(['category' => fn ($q) => $q->field('id,type,status')])
            ->where('id', $id)
            ->findOrEmpty();

        $slug = $article->isEmpty() ? '' : (string) ($article->slug ?? '');

        if ($article->isEmpty()) {
            self::removeArticle($id, $slug);

            return false;
        }

        $category = $article->category;
        if (
            CmsArticleStatusEnum::PUBLISHED->value !== (int) $article->status
            || null === $category
            || CmsStatusEnum::SHOW->value !== (int) $category->status
        ) {
            self::removeArticle($id, $slug);

            return false;
        }

        return self::writeArticle($id, (string) $category->type, $slug);
    }

    /**
     * 同步一个栏目（单页 / 协议 / 栏目改名后调用）
     *
     * @param int $id
     * @return bool
     */
    public static function syncCategory(int $id): bool
    {
        $category = CmsCategory::where('id', $id)->findOrEmpty();
        if ($category->isEmpty() || CmsStatusEnum::SHOW->value !== (int) $category->status) {
            if (!$category->isEmpty() && CmsCategoryTypeEnum::AGREEMENT->value === (string) $category->type) {
                self::removeAgreement((string) $category->slug);
            }
            if (!$category->isEmpty() && CmsCategoryTypeEnum::SINGLE->value === (string) $category->type) {
                self::removePage((int) $category->id);
            }

            return false;
        }

        $ok = false;
        if (CmsCategoryTypeEnum::AGREEMENT->value === (string) $category->type) {
            $ok = self::writeAgreement((string) $category->slug);
        } elseif (CmsCategoryTypeEnum::SINGLE->value === (string) $category->type) {
            $ok = self::writePage((int) $category->id);
        }

        return $ok;
    }

    /**
     * 全部频道目录
     *
     * @return array
     */
    private static function listChannels(): array
    {
        return ['news', 'products', 'services', 'events', 'cases'];
    }

    /**
     * 文章详情路径（栏目类型决定频道目录）
     *
     * @param int    $id
     * @param int    $type
     * @param string $slug 产品 / 服务频道优先使用 slug
     * @return string
     */
    private static function articlePath(int $id, string $type, string $slug = ''): string
    {
        $channel = self::CHANNEL_PATHS[$type] ?? 'news';
        // 所有频道详情统一优先使用 slug；历史文章没有 slug 时回退数字 id
        $key = '' !== trim($slug) ? trim($slug) : (string) $id;

        return '/' . $channel . '/' . $key;
    }

    /**
     * 写文章详情快照
     *
     * @param int    $id
     * @param int    $type
     * @param string $slug
     * @return bool
     */
    private static function writeArticle(int $id, string $type, string $slug = ''): bool
    {
        $article = (new CmsArticleLogic())->frontDetail($id, 'web', false);
        if (empty($article)) {
            self::removeArticle($id, $slug);

            return false;
        }

        $path = self::articlePath($id, $type, $slug);
        $title = trim((string) ($article['seo_title'] ?: $article['title']));
        $description = trim((string) ($article['seo_description'] ?: $article['description']));
        if ('' === $description) {
            $description = self::excerpt((string) ($article['content'] ?? ''));
        }

        $body = '<article class="seo-snapshot seo-article">'
            . '<div class="seo-kicker">' . self::e(self::channelLabel($type)) . '</div>'
            . '<h1>' . self::e((string) $article['title']) . '</h1>'
            . ($description !== '' ? '<p class="seo-lead">' . self::e($description) . '</p>' : '')
            . '<div class="seo-meta">'
            . ('' !== (string) ($article['author'] ?? '') ? '<span>' . self::e((string) $article['author']) . '</span>' : '')
            . (!empty($article['publish_time']) ? '<span>' . self::e((string) $article['publish_time']) . '</span>' : '')
            . '<span>' . (int) ($article['click_count'] ?? 0) . ' 次阅读</span>'
            . '</div>'
            . '<div class="seo-content">' . self::fixUrls(HtmlSanitizerService::clean((string) ($article['content'] ?? ''))) . '</div>'
            . '<p class="seo-back"><a href="' . self::e('/' . self::channelPath($type)) . '">返回'
            . self::e(self::channelLabel($type)) . '</a></p>'
            . '</article>';

        $jsonLd = [
            '@context'         => 'https://schema.org',
            '@type'            => 'Article',
            'headline'         => (string) $article['title'],
            'description'      => $description,
            'image'            => self::absoluteUrl((string) ($article['image_desc'] ?? $article['image'] ?? '')),
            'datePublished'    => self::isoTime((string) ($article['publish_time'] ?? '')),
            'dateModified'     => self::isoTime((string) ($article['update_time'] ?? $article['publish_time'] ?? '')),
            'author'           => [
                '@type' => 'Person',
                'name'  => (string) ($article['author'] ?: config('site.name', 'Movesay')),
            ],
            'publisher'        => [
                '@type' => 'Organization',
                'name'  => (string) config('site.name', 'Movesay'),
            ],
            'mainEntityOfPage' => self::absoluteUrl($path),
        ];

        return self::save($path . '/index.html', self::renderPage([
            'title'       => $title,
            'description' => $description,
            'keywords'    => (string) ($article['seo_keywords'] ?? ''),
            'canonical'   => self::absoluteUrl($path),
            'image'       => self::absoluteUrl((string) ($article['image_desc'] ?? $article['image'] ?? '')),
            'type'        => 'article',
            'published'   => self::isoTime((string) ($article['publish_time'] ?? '')),
            'modified'    => self::isoTime((string) ($article['update_time'] ?? $article['publish_time'] ?? '')),
            'robots'      => 'index,follow',
        ], $body, $jsonLd));
    }

    /**
     * 写频道列表快照
     *
     * @param string $channel
     * @return bool
     */
    private static function writeChannelList(string $channel): bool
    {
        $type = array_search($channel, self::CHANNEL_PATHS, true);
        $params = ['page_no' => 1, 'page_size' => 20];
        if (false !== $type) {
            $params['type'] = $type;
        }

        $data = (new CmsArticleLogic())->frontLists($params);
        $label = self::channelLabel(false === $type ? CmsCategoryTypeEnum::NORMAL->value : (string) $type);
        $description = self::channelDescription($channel);
        $path = '/' . $channel;

        $items = '';
        foreach ($data['lists'] as $item) {
            $link = self::articlePath(
                (int) $item['id'],
                (string) ($item['category_type'] ?? CmsCategoryTypeEnum::NORMAL->value),
                (string) ($item['slug'] ?? '')
            );
            $summary = (string) ($item['description'] ?: self::excerpt((string) ($item['content'] ?? '')));
            $items .= '<li><a href="' . self::e($link) . '">'
                . '<strong>' . self::e((string) $item['title']) . '</strong>'
                . '<span>' . self::e($summary) . '</span>'
                . '<em>' . self::e((string) ($item['publish_time'] ?? '')) . '</em>'
                . '</a></li>';
        }
        if ('' === $items) {
            $items = '<li class="seo-empty">这个频道还没有发布内容</li>';
        }

        $body = '<main class="seo-snapshot seo-list">'
            . '<div class="seo-kicker">MOVESAY / ' . self::e(strtoupper($channel)) . '</div>'
            . '<h1>' . self::e($label) . '</h1>'
            . '<p class="seo-lead">' . self::e($description) . '</p>'
            . '<ul class="seo-list-items">' . $items . '</ul>'
            . '</main>';

        $jsonLd = [
            '@context'    => 'https://schema.org',
            '@type'       => 'CollectionPage',
            'name'        => $label,
            'description' => $description,
            'url'         => self::absoluteUrl($path),
            'mainEntity'  => [
                '@type'           => 'ItemList',
                'numberOfItems'   => count($data['lists']),
                'itemListElement' => array_map(static fn (array $item, int $index): array => [
                    '@type'    => 'ListItem',
                    'position' => $index + 1,
                    'url'      => self::absoluteUrl(self::articlePath(
                        (int) $item['id'],
                        (string) ($item['category_type'] ?? CmsCategoryTypeEnum::NORMAL->value),
                        (string) ($item['slug'] ?? '')
                    )),
                    'name'     => (string) $item['title'],
                ], $data['lists'], array_keys($data['lists'])),
            ],
        ];

        return self::save($path . '/index.html', self::renderPage([
            'title'       => $label,
            'description' => $description,
            'keywords'    => '',
            'canonical'   => self::absoluteUrl($path),
            'image'       => '',
            'type'        => 'website',
            'robots'      => 'index,follow',
        ], $body, $jsonLd));
    }

    /**
     * 写单页快照
     *
     * @param int $id
     * @return bool
     */
    private static function writePage(int $id): bool
    {
        $page = CmsCategoryLogic::frontDetail($id);
        if (empty($page)) {
            self::removePage($id);

            return false;
        }

        $path = '/page/' . $id;
        $description = (string) ($page['seo_description'] ?: $page['description'] ?: self::excerpt((string) $page['content']));

        $body = '<main class="seo-snapshot seo-page">'
            . '<div class="seo-kicker">PAGE / ' . self::e((string) $page['name']) . '</div>'
            . '<h1>' . self::e((string) $page['name']) . '</h1>'
            . ($description !== '' ? '<p class="seo-lead">' . self::e($description) . '</p>' : '')
            . '<div class="seo-content">' . self::fixUrls(HtmlSanitizerService::clean((string) $page['content'])) . '</div>'
            . '</main>';

        return self::save($path . '/index.html', self::renderPage([
            'title'       => (string) ($page['seo_title'] ?: $page['name']),
            'description' => $description,
            'keywords'    => (string) ($page['seo_keywords'] ?? ''),
            'canonical'   => self::absoluteUrl($path),
            'image'       => self::absoluteUrl((string) ($page['image_desc'] ?? $page['image'] ?? '')),
            'type'        => 'website',
            'robots'      => 'index,follow',
        ], $body, [
            '@context'    => 'https://schema.org',
            '@type'       => 'WebPage',
            'name'        => (string) $page['name'],
            'description' => $description,
            'url'         => self::absoluteUrl($path),
        ]));
    }

    /**
     * 写协议快照（无页头页尾，纯正文）
     *
     * @param string $slug
     * @return bool
     */
    private static function writeAgreement(string $slug): bool
    {
        $slug = strtolower(trim($slug));
        if ('' === $slug) {
            return false;
        }

        $agreement = CmsCategoryLogic::frontAgreement($slug);
        if (empty($agreement)) {
            self::removeAgreement($slug);

            return false;
        }

        $path = '/agreement/' . $slug;
        $description = (string) ($agreement['seo_description'] ?: $agreement['description'] ?: self::excerpt((string) $agreement['content']));
        $versionLine = !empty($agreement['version'])
            ? '版本 ' . $agreement['version'] . ' · 生效于 ' . substr((string) $agreement['effective_time'], 0, 10)
            : '';

        $body = '<main class="seo-snapshot seo-agreement">'
            . '<div class="seo-brand">MOVESAY</div>'
            . '<div class="seo-kicker">LEGAL / ' . self::e($slug) . '</div>'
            . '<h1>' . self::e((string) $agreement['name']) . '</h1>'
            . ($description !== '' ? '<p class="seo-lead">' . self::e($description) . '</p>' : '')
            . '<div class="seo-meta">' . ($versionLine !== '' ? '<span>' . self::e($versionLine) . '</span>' : '')
            . '<span>适用于 Movesay 全站</span></div>'
            . '<div class="seo-content">' . self::fixUrls(HtmlSanitizerService::clean((string) $agreement['content'])) . '</div>'
            . '</main>';

        return self::save($path . '/index.html', self::renderPage([
            'title'       => (string) ($agreement['seo_title'] ?: $agreement['name']),
            'description' => $description,
            'keywords'    => (string) ($agreement['seo_keywords'] ?? ''),
            'canonical'   => self::absoluteUrl($path),
            'image'       => '',
            'type'        => 'website',
            'robots'      => 'index,follow',
        ], $body, [
            '@context'    => 'https://schema.org',
            '@type'       => 'WebPage',
            'name'        => (string) $agreement['name'],
            'description' => $description,
            'url'         => self::absoluteUrl($path),
            'dateModified' => self::isoTime((string) ($agreement['update_time'] ?? '')),
        ]));
    }

    /**
     * 把正文注入壳并落盘
     *
     * @param string $relativePath public/web 下的相对路径
     * @param string $html
     * @return bool
     */
    private static function save(string $relativePath, string $html): bool
    {
        if ('' === $html) {
            return false;
        }

        $relative = ltrim($relativePath, '/');
        // 对外 URL 与 public/web 下的相对路径现在是同一套（站点根就是 public/web）
        $file = self::webRoot() . '/' . $relative;
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        return false !== @file_put_contents($file, $html, LOCK_EX);
    }

    /**
     * 渲染完整 HTML
     *
     * @param array  $meta
     * @param string $body
     * @param array  $jsonLd
     * @return string
     */
    private static function renderPage(array $meta, string $body, array $jsonLd): string
    {
        $shell = self::shell();
        if ('' === $shell) {
            return '';
        }

        $title = trim((string) $meta['title']);
        $siteName = (string) config('site.name', 'Movesay');
        $fullTitle = '' === $title || str_contains($title, $siteName) ? $title : $title . ' - ' . $siteName;

        $tags = '<title>' . self::e($fullTitle) . '</title>'
            . '<meta name="description" content="' . self::e((string) $meta['description']) . '">'
            . ('' !== (string) $meta['keywords'] ? '<meta name="keywords" content="' . self::e((string) $meta['keywords']) . '">' : '')
            . '<meta name="robots" content="' . self::e((string) ($meta['robots'] ?? 'index,follow')) . '">'
            . '<link rel="canonical" href="' . self::e((string) $meta['canonical']) . '">'
            . '<meta property="og:site_name" content="' . self::e($siteName) . '">'
            . '<meta property="og:type" content="' . self::e((string) ($meta['type'] ?? 'website')) . '">'
            . '<meta property="og:title" content="' . self::e($fullTitle) . '">'
            . '<meta property="og:description" content="' . self::e((string) $meta['description']) . '">'
            . '<meta property="og:url" content="' . self::e((string) $meta['canonical']) . '">'
            . ('' !== (string) $meta['image'] ? '<meta property="og:image" content="' . self::e((string) $meta['image']) . '">' : '')
            . '<meta name="twitter:card" content="summary_large_image">'
            . '<meta name="twitter:title" content="' . self::e($fullTitle) . '">'
            . '<meta name="twitter:description" content="' . self::e((string) $meta['description']) . '">'
            . ('' !== (string) $meta['image'] ? '<meta name="twitter:image" content="' . self::e((string) $meta['image']) . '">' : '')
            . '<script type="application/ld+json">' . self::json($jsonLd) . '</script>'
            . self::snapshotStyle();

        $shell = (string) preg_replace('~<title>.*?</title>~is', '', $shell, 1);
        $shell = (string) preg_replace('~</head>~i', $tags . '</head>', $shell, 1);

        $replacement = '<div id="__nuxt">' . $body . '</div>';
        $shell = (string) preg_replace(
            '~<div id="__nuxt">.*?</div>(?=<script type="application/json")~s',
            $replacement,
            $shell,
            1,
            $count
        );

        if (0 === $count) {
            $shell = (string) preg_replace('~<div id="__nuxt">.*?</div>~s', $replacement, $shell, 1);
        }

        return $shell;
    }

    /**
     * 首屏静态正文的最小样式：Nuxt 启动后整段被替换，不影响正常页面
     *
     * @return string
     */
    private static function snapshotStyle(): string
    {
        return '<style>#__nuxt .seo-snapshot{box-sizing:border-box;max-width:860px;margin:0 auto;padding:48px 20px 64px;color:#17211d;font:16px/1.8 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:#f3f5f2;min-height:100vh}'
            . '#__nuxt .seo-agreement{padding-top:64px}'
            . '#__nuxt .seo-brand{font-size:12px;font-weight:700;letter-spacing:.2em;margin-bottom:32px}'
            . '#__nuxt .seo-kicker{font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:#8b9691}'
            . '#__nuxt .seo-snapshot h1{font-size:36px;line-height:1.25;margin:10px 0 18px;font-weight:700}'
            . '#__nuxt .seo-lead{color:#69756f;max-width:720px;margin:0 0 20px}'
            . '#__nuxt .seo-meta{display:flex;flex-wrap:wrap;gap:16px;color:#8b9691;font-size:12px;margin-bottom:28px}'
            . '#__nuxt .seo-content{border-top:1px solid #e3e8e4;padding-top:28px}'
            . '#__nuxt .seo-content h2{font-size:22px;margin:28px 0 10px}'
            . '#__nuxt .seo-content h3{font-size:18px;margin:22px 0 8px}'
            . '#__nuxt .seo-content p{margin:0 0 16px}'
            . '#__nuxt .seo-content img{max-width:100%;height:auto}'
            . '#__nuxt .seo-content table{width:100%;border-collapse:collapse}'
            . '#__nuxt .seo-content td,#__nuxt .seo-content th{border:1px solid #e3e8e4;padding:8px}'
            . '#__nuxt .seo-back{margin-top:36px}'
            . '#__nuxt .seo-list-items{list-style:none;padding:0;margin:28px 0 0}'
            . '#__nuxt .seo-list-items li{border-top:1px solid #e3e8e4;padding:18px 0}'
            . '#__nuxt .seo-list-items a{display:block;color:inherit;text-decoration:none}'
            . '#__nuxt .seo-list-items strong{display:block;font-size:18px;margin-bottom:6px}'
            . '#__nuxt .seo-list-items span{display:block;color:#69756f;font-size:14px}'
            . '#__nuxt .seo-list-items em{display:block;color:#98a29d;font-size:12px;font-style:normal;margin-top:8px}'
            . '#__nuxt .seo-empty{color:#8b9691}'
            . '#__nuxt .seo-content a,#__nuxt .seo-back a{color:#1c6b4a}'
            . '@media(max-width:640px){#__nuxt .seo-snapshot{padding:28px 16px 48px}#__nuxt .seo-snapshot h1{font-size:28px}}'
            . '</style>';
    }

    /**
     * 读取 SPA 壳
     *
     * @return string
     */
    private static function shell(): string
    {
        if (null === self::$shell) {
            $file = self::webRoot() . '/200.html';
            self::$shell = is_file($file) ? (string) file_get_contents($file) : '';
        }

        return self::$shell;
    }

    /**
     * public/web 绝对路径
     *
     * @return string
     */
    private static function webRoot(): string
    {
        return root_path() . 'public/web';
    }

    /**
     * 站点根地址（统一补 https，去掉末尾斜杠）
     *
     * @return string
     */
    private static function siteBase(): string
    {
        $url = trim((string) config('site.url', ''));
        if ('' === $url) {
            $url = (string) config('site.name', 'www.movesay.com');
        }
        if (!preg_match('~^https?://~i', $url)) {
            $url = 'https://' . $url;
        }

        return rtrim($url, '/');
    }

    /**
     * 转绝对地址
     *
     * @param string $path
     * @return string
     */
    private static function absoluteUrl(string $path): string
    {
        $path = trim($path);
        if ('' === $path) {
            return '';
        }
        if (preg_match('~^https?://~i', $path)) {
            // 快照在命令行/后台生成时，上传域可能是 localhost；对外地址统一换成站点域名
            if (preg_match('~^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?(/.*)?$~i', $path, $match)) {
                return self::siteBase() . ($match[1] ?? '/');
            }

            return $path;
        }

        return self::siteBase() . '/' . ltrim($path, '/');
    }

    /**
     * 把正文里的本地上传地址换成站点域名
     *
     * @param string $html
     * @return string
     */
    private static function fixUrls(string $html): string
    {
        return (string) preg_replace(
            '~https?://(?:localhost|127\.0\.0\.1)(?::\d+)?~i',
            self::siteBase(),
            $html
        );
    }

    /**
     * sitemap.xml
     *
     * @return int 写入的 URL 数
     */
    private static function writeSitemap(): int
    {
        // 站点 sitemap 由 Nuxt 构建期生成（public/web/sitemap.xml），后端只负责内容快照。
        return 0;
    }

    /**
     * 清理已下线 / 已删除内容的旧快照
     *
     * @param array $validArticlePaths
     * @param array $validPageIds
     * @param array $validSlugs
     * @return void
     */
    private static function cleanupStale(array $validArticlePaths, array $validPageIds, array $validSlugs): void
    {
        foreach (self::listChannels() as $channel) {
            $dir = self::webRoot() . '/' . $channel;
            foreach (glob($dir . '/*', GLOB_ONLYDIR) ?: [] as $child) {
                $key = basename($child);
                if (isset($validArticlePaths['/' . $channel . '/' . $key])) {
                    continue;
                }
                self::removeDir($child);
            }
        }

        foreach (glob(self::webRoot() . '/page/*', GLOB_ONLYDIR) ?: [] as $child) {
            $id = (int) basename($child);
            if ($id <= 0 || isset($validPageIds[$id])) {
                continue;
            }
            self::removeDir($child);
        }

        foreach (glob(self::webRoot() . '/agreement/*', GLOB_ONLYDIR) ?: [] as $child) {
            $slug = basename($child);
            if (isset($validSlugs[$slug])) {
                continue;
            }
            self::removeDir($child);
        }
    }

    /**
     * 删除文章的全部频道快照
     *
     * @param int    $id
     * @param string $slug
     * @return void
     */
    public static function removeArticle(int $id, string $slug = ''): void
    {
        foreach (self::listChannels() as $channel) {
            self::removeDir(self::webRoot() . '/' . $channel . '/' . $id);
            if ('' !== $slug) {
                self::removeDir(self::webRoot() . '/' . $channel . '/' . $slug);
            }
        }
    }

    /**
     * 删除单页快照
     *
     * @param int $id
     * @return void
     */
    private static function removePage(int $id): void
    {
        self::removeDir(self::webRoot() . '/page/' . $id);
    }

    /**
     * 删除协议快照
     *
     * @param string $slug
     * @return void
     */
    private static function removeAgreement(string $slug): void
    {
        if ('' !== $slug) {
            self::removeDir(self::webRoot() . '/agreement/' . $slug);
        }
    }

    /**
     * 删除只含 index.html 的快照目录
     *
     * @param string $dir
     * @return void
     */
    private static function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($dir);
    }

    /**
     * 频道文案
     *
     * @param string $type
     * @return string
     */
    private static function channelLabel(string $type): string
    {
        return match ($type) {
            CmsCategoryTypeEnum::PRODUCT->value  => '产品',
            CmsCategoryTypeEnum::SERVICE->value  => '服务',
            CmsCategoryTypeEnum::ACTIVITY->value => '活动',
            CmsCategoryTypeEnum::CASE->value     => '案例',
            default                              => '资讯',
        };
    }

    /**
     * 频道路径
     *
     * @param string $type
     * @return string
     */
    private static function channelPath(string $type): string
    {
        return self::CHANNEL_PATHS[$type] ?? 'news';
    }

    /**
     * 频道描述
     *
     * @param string $channel
     * @return string
     */
    private static function channelDescription(string $channel): string
    {
        return match ($channel) {
            'product'  => '产品与解决方案：把门店经营、内容与会员串在一条线上。',
            'service'  => '服务能力：从内容运营到门店数字化，按场景落地。',
            'activity' => '活动与动态：最近在发生的事，以及可以参与的计划。',
            'case'     => '客户案例：真实团队如何使用 Movesay 改善经营。',
            default    => '资讯与洞察：产品、内容、门店经营与会员运营的实践记录。',
        };
    }

    /**
     * 从正文提取摘要
     *
     * @param string $content
     * @return string
     */
    private static function excerpt(string $content): string
    {
        $text = trim((string) preg_replace('~[\s\x{00A0}]+~u', ' ', strip_tags($content)));

        return mb_substr($text, 0, 120);
    }

    /**
     * 时间转 ISO 8601
     *
     * @param string $time
     * @return string
     */
    private static function isoTime(string $time): string
    {
        $ts = strtotime($time);

        return false === $ts ? '' : date('c', $ts);
    }

    /**
     * JSON-LD 编码：防止正文里的 </script> 提前闭合脚本
     *
     * @param array $data
     * @return string
     */
    private static function json(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    /**
     * HTML 转义
     *
     * @param string $value
     * @return string
     */
    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
