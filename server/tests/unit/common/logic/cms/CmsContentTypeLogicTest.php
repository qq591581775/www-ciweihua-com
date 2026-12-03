<?php

declare(strict_types=1);

namespace tests\unit\common\logic\cms;

use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\logic\cms\CmsArticleLogic;
use app\common\logic\cms\CmsCategoryLogic;
use app\common\logic\cms\CmsTagLogic;
use tests\TestCase;

/**
 * 内容类型、协议与标签自动内联
 */
class CmsContentTypeLogicTest extends TestCase
{
    private function makeCategory(string $name, string $type, array $extra = []): int
    {
        return CmsCategoryLogic::add(array_merge([
            'name'   => $name . '_' . uniqid(),
            'type'   => $type,
            'status' => 1,
        ], $extra))['id'];
    }

    private function flattenTreeIds(array $nodes): array
    {
        $ids = [];
        foreach ($nodes as $node) {
            $ids[] = (int) $node['id'];
            if (!empty($node['children'])) {
                $ids = array_merge($ids, $this->flattenTreeIds($node['children']));
            }
        }

        return $ids;
    }

    private function makeArticle(int $cid, string $title): int
    {
        return CmsArticleLogic::add([
            'cid'     => $cid,
            'title'   => $title . '_' . uniqid(),
            'content' => '<p>正文</p>',
            'status'  => 1,
        ])['id'];
    }

    public function testTypeEnumOnlyTreatsContentChannelsAsArticleChannels(): void
    {
        $this->assertTrue(CmsCategoryTypeEnum::PRODUCT->isArticleChannel());
        $this->assertTrue(CmsCategoryTypeEnum::SERVICE->isArticleChannel());
        $this->assertTrue(CmsCategoryTypeEnum::ACTIVITY->isArticleChannel());
        $this->assertTrue(CmsCategoryTypeEnum::CASE->isArticleChannel());

        $this->assertFalse(CmsCategoryTypeEnum::SINGLE->isArticleChannel());
        $this->assertFalse(CmsCategoryTypeEnum::AGREEMENT->isArticleChannel());

        $this->assertTrue(CmsCategoryTypeEnum::SINGLE->hasOwnContent());
        $this->assertTrue(CmsCategoryTypeEnum::AGREEMENT->hasOwnContent());
        $this->assertFalse(CmsCategoryTypeEnum::PRODUCT->hasOwnContent());
    }

    public function testFrontListsFiltersByChannelType(): void
    {
        $productCid = $this->makeCategory('产品栏目', CmsCategoryTypeEnum::PRODUCT->value);
        $serviceCid = $this->makeCategory('服务栏目', CmsCategoryTypeEnum::SERVICE->value);
        $productId = $this->makeArticle($productCid, '产品文章');
        $serviceId = $this->makeArticle($serviceCid, '服务文章');

        $productRows = (new CmsArticleLogic())->frontLists([
            'cid'       => $productCid,
            'type'      => CmsCategoryTypeEnum::PRODUCT->value,
            'page_size' => 20,
        ])['lists'];
        $this->assertSame([$productId], array_column($productRows, 'id'));

        // 类型与栏目不匹配时返回空，不能退化成「忽略类型」把服务文章也翻出来
        $mismatch = (new CmsArticleLogic())->frontLists([
            'cid'       => $productCid,
            'type'      => CmsCategoryTypeEnum::SERVICE->value,
            'page_size' => 20,
        ]);
        $this->assertSame([], $mismatch['lists']);
        $this->assertSame(0, $mismatch['count']);

        // 协议类型不是文章频道，同样不返回任何文章
        $agreement = (new CmsArticleLogic())->frontLists([
            'type'      => CmsCategoryTypeEnum::AGREEMENT->value,
            'page_size' => 20,
        ]);
        $this->assertSame([], $agreement['lists']);

        // 未注册的类型值直接按空处理
        $invalid = (new CmsArticleLogic())->frontLists(['type' => 'invalid', 'page_size' => 20]);
        $this->assertSame([], $invalid['lists']);
    }

    public function testFrontAgreementReturnsOnlyAgreementBySlug(): void
    {
        $slug = 'test-agreement-' . uniqid();
        $this->makeCategory('测试协议', CmsCategoryTypeEnum::AGREEMENT->value, [
            'slug'    => $slug,
            'content' => '<p>协议正文</p>',
        ]);

        $agreement = CmsCategoryLogic::frontAgreement($slug);
        $this->assertSame($slug, $agreement['slug']);
        $this->assertSame('<p>协议正文</p>', $agreement['content']);

        // 协议不进前台导航树
        $treeIds = $this->flattenTreeIds(CmsCategoryLogic::frontTree());
        $this->assertNotContains((int) $agreement['id'], $treeIds);

        // 普通栏目即使有正文也不能走协议接口
        $pageCid = $this->makeCategory('普通页面', CmsCategoryTypeEnum::SINGLE->value, [
            'content' => '<p>单页正文</p>',
        ]);
        $this->assertSame([], CmsCategoryLogic::frontAgreement((string) $pageCid));
        $this->assertSame([], CmsCategoryLogic::frontAgreement('not-exists'));
    }

    public function testInlineOnlyPlainTextAndOncePerKeyword(): void
    {
        $suffix   = substr(uniqid(), -4);
        $brand    = '品牌' . $suffix;
        $store    = '门店' . $suffix;
        $brandTag = CmsTagLogic::add(['name' => $brand, 'status' => 1, 'is_inline' => 1])['id'];
        $storeTag = CmsTagLogic::add(['name' => $store, 'status' => 1, 'is_inline' => 1])['id'];

        $html = '<p>' . $brand . '与' . $store . '</p><a>' . $brand . '</a><code>' . $store . '</code><p>' . $brand . '</p>';

        $output = CmsTagLogic::inlineArticleContent(
            $html,
            [
                ['id' => $brandTag, 'name' => $brand, 'is_inline' => 1],
                ['id' => $storeTag, 'name' => $store, 'is_inline' => 1],
            ],
            'web'
        );

        // 每个关键词只链一次；已有链接与代码块内部一律跳过
        $this->assertSame(2, substr_count($output, 'class="cms-inline-link"'));
        $this->assertStringContainsString('<a>' . $brand . '</a>', $output);
        $this->assertStringContainsString('<code>' . $store . '</code>', $output);
        $this->assertStringContainsString('/web/news?tag_id=' . $brandTag, $output);
    }

    public function testInlinePrefersLongestKeyword(): void
    {
        $suffix   = substr(uniqid(), -4);
        $short    = '品牌' . $suffix;
        $long     = $short . '故事';
        $shortTag = CmsTagLogic::add(['name' => $short, 'status' => 1])['id'];
        $longTag  = CmsTagLogic::add(['name' => $long, 'status' => 1])['id'];

        $output = CmsTagLogic::inlineArticleContent(
            '<p>' . $long . '</p><p>' . $short . '</p>',
            [
                ['id' => $shortTag, 'name' => $short, 'is_inline' => 1],
                ['id' => $longTag, 'name' => $long, 'is_inline' => 1],
            ]
        );

        // 第一段命中长词，第二段才轮到短词
        $this->assertStringContainsString('>' . $long . '</a>', $output);
        $this->assertStringContainsString('/web/news?tag_id=' . $longTag, $output);
        $this->assertStringContainsString('/web/news?tag_id=' . $shortTag, $output);
    }

    public function testInlineSkipsDisabledTagAndWapUsesWapUrl(): void
    {
        $tagId = CmsTagLogic::add(['name' => '数字内联', 'status' => 1, 'is_inline' => 1])['id'];

        $enabled = CmsTagLogic::inlineArticleContent(
            '<p>数字内联</p>',
            [['id' => $tagId, 'name' => '数字内联', 'is_inline' => 1]],
            'wap'
        );
        $this->assertStringContainsString('/wap/pages/news/index?tag_id=' . $tagId, $enabled);

        $disabled = CmsTagLogic::inlineArticleContent(
            '<p>数字内联</p>',
            [['id' => $tagId, 'name' => '数字内联', 'is_inline' => 0]]
        );
        $this->assertSame('<p>数字内联</p>', $disabled);
    }
}
