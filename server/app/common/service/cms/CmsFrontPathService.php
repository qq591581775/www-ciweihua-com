<?php

declare(strict_types=1);

namespace app\common\service\cms;

use app\common\model\cms\CmsCategory;

/**
 * 后台列表的「访问前台」链接
 *
 * 各站前台路径不统一（导航站工具是 /sites/{slug}，资讯站是 /news/{slug}），
 * 所以路径模板放在 config/cms.php，谁有前台页面谁填。
 * 模板留空表示前台还没有对应页面，后台就不渲染链接，免得把管理员送到 404。
 */
class CmsFrontPathService
{
    /**
     * 栏目映射：id => ['slug' => ..., 'pid' => ..., 'type' => ...]
     *
     * 列表一次几十行，逐行查栏目会变成 N+1，这里一次取全表在内存里找。
     *
     * @var array<int, array<string, mixed>>|null
     */
    private static ?array $categories = null;

    /**
     * 清掉请求内缓存（集成测试同进程连发请求时用）
     *
     * @return void
     */
    public static function flush(): void
    {
        self::$categories = null;
    }

    /**
     * 文章在前台的地址
     *
     * @param array $article
     * @return string
     */
    public static function article(array $article): string
    {
        $cid = (int) ($article['cid'] ?? 0);
        $cat = self::categories()[$cid] ?? null;

        // 单页 / 协议 / 内容栏目在前台就是栏目自己的地址，其余是「顶级栏目 + slug」，两套模板分开配
        $key = $cat && in_array($cat['type'], ['page', 'agreement', 'single'], true) ? 'page' : 'article';
        $tpl = (string) config('cms.front_path.' . $key);
        if ('' === $tpl) {
            return '';
        }

        return self::fill($tpl, [
            '{id}'       => (string) ($article['id'] ?? ''),
            '{slug}'     => (string) ($article['slug'] ?? ''),
            '{cid}'      => (string) $cid,
            '{category}' => (string) ($cat['slug'] ?? ''),
            '{root}'     => self::rootSlugOf($cid),
        ]);
    }

    /**
     * 栏目在前台的地址
     *
     * @param array $category
     * @return string
     */
    public static function category(array $category): string
    {
        // 外链栏目（首页就是这种）前台指向它自己的 link_url，不走栏目模板
        if ('link' === ($category['type'] ?? '') && !empty($category['link_url'])) {
            return (string) $category['link_url'];
        }

        $tpl = (string) config('cms.front_path.category');
        if ('' === $tpl) {
            return '';
        }

        return self::fill($tpl, [
            '{id}'   => (string) ($category['id'] ?? ''),
            '{slug}' => (string) ($category['slug'] ?? ''),
            '{path}' => self::pathOf((int) ($category['id'] ?? 0)),
        ]);
    }

    /**
     * 标签在前台的地址
     *
     * @param array $tag
     * @return string
     */
    public static function tag(array $tag): string
    {
        $tpl = (string) config('cms.front_path.tag');
        if ('' === $tpl) {
            return '';
        }

        return self::fill($tpl, [
            '{id}'   => (string) ($tag['id'] ?? ''),
            '{slug}' => TagSlugService::of((string) ($tag['name'] ?? ''), (int) ($tag['id'] ?? 0)),
        ]);
    }

    /**
     * 栏目全表映射
     *
     * @return array<int, array<string, mixed>>
     */
    private static function categories(): array
    {
        if (null === self::$categories) {
            self::$categories = [];
            foreach (CmsCategory::field('id,pid,slug,type')->select()->toArray() as $row) {
                self::$categories[(int) $row['id']] = [
                    'slug' => (string) $row['slug'],
                    'pid'  => (int) $row['pid'],
                    'type' => (string) $row['type'],
                ];
            }
        }

        return self::$categories;
    }

    /**
     * 顶级栏目别名：文章地址里的频道段
     *
     * @param int $cid
     * @return string
     */
    private static function rootSlugOf(int $cid): string
    {
        $map   = self::categories();
        $guard = 0;
        while (isset($map[$cid]) && 0 !== $map[$cid]['pid'] && $guard++ < 20) {
            $cid = $map[$cid]['pid'];
        }

        return (string) ($map[$cid]['slug'] ?? '');
    }

    /**
     * 栏目完整路径：子栏目拼上父级，如 sites/writing
     *
     * @param int $cid
     * @return string
     */
    private static function pathOf(int $cid): string
    {
        $map   = self::categories();
        $parts = [];
        $guard = 0;
        while (isset($map[$cid]) && $guard++ < 20) {
            $slug = (string) $map[$cid]['slug'];
            if ('' !== $slug) {
                array_unshift($parts, $slug);
            }
            if (0 === $map[$cid]['pid']) {
                break;
            }
            $cid = $map[$cid]['pid'];
        }

        return implode('/', $parts);
    }

    /**
     * 套模板
     *
     * @param string               $tpl
     * @param array<string,string> $vars
     * @return string
     */
    private static function fill(string $tpl, array $vars): string
    {
        $path = strtr($tpl, $vars);

        // 变量为空会留下 //，顺手压成一条，末尾的 / 也去掉
        $path = preg_replace('#/{2,}#', '/', $path) ?? $path;
        $path = rtrim($path, '/');

        return '' === $path ? '' : $path;
    }
}