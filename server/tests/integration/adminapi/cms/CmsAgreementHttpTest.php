<?php

declare(strict_types=1);

namespace tests\integration\adminapi\cms;

use app\common\enum\cms\CmsCategoryTypeEnum;
use tests\HttpTestCase;

/**
 * 协议类型栏目 HTTP 集成测试
 */
class CmsAgreementHttpTest extends HttpTestCase
{
    public function testAgreementRequiresSlug(): void
    {
        $response = $this->post('/adminapi/cms.category/add', [
            'name'   => '缺少别名的协议',
            'type'   => CmsCategoryTypeEnum::AGREEMENT->value,
            'status' => 1,
        ]);

        $this->assertFailed($response);
    }

    public function testLegacyNumericTypeIsRejected(): void
    {
        $response = $this->post('/adminapi/cms.category/add', [
            'name'   => '旧数字类型栏目',
            'type'   => 8,
            'status' => 1,
        ]);

        $this->assertFailed($response);
    }

    public function testAddAgreementAndReadFromFront(): void
    {
        $slug = 'http-agreement-' . uniqid();

        $add = $this->post('/adminapi/cms.category/add', [
            'pid'      => 0,
            'name'     => 'HTTP 测试协议',
            'type'     => CmsCategoryTypeEnum::AGREEMENT->value,
            'slug'     => $slug,
            'content'  => '<p>协议 HTTP 正文</p>',
            'status'   => 1,
            'sort'     => 10,
            'seo_title' => 'HTTP 协议 SEO',
        ]);
        $this->assertSuccess($add);
        $id = (int) $add['data']['id'];

        // 协议不进入栏目树，列表里只按 type=agreement 命中
        $lists = $this->get('/adminapi/cms.category/lists', [
            'type' => CmsCategoryTypeEnum::AGREEMENT->value,
            'page' => 1,
            'limit' => 10,
        ]);
        $this->assertSuccess($lists);
        $this->assertContains($slug, array_column($lists['data']['lists'], 'slug'));

        // 前台按别名取，无需登录
        $front = $this->getAnonymous('/api/cms.category/agreement', ['slug' => $slug]);
        $this->assertSuccess($front);
        $this->assertSame($id, (int) $front['data']['id']);
        $this->assertSame('<p>协议 HTTP 正文</p>', $front['data']['content']);
        $this->assertSame('HTTP 协议 SEO', $front['data']['seo_title']);
    }

    public function testDuplicateSlugFails(): void
    {
        $slug = 'duplicate-agreement-' . uniqid();

        $this->post('/adminapi/cms.category/add', [
            'name'   => '首个协议',
            'type'   => CmsCategoryTypeEnum::AGREEMENT->value,
            'slug'   => $slug,
            'status' => 1,
        ]);

        $duplicate = $this->post('/adminapi/cms.category/add', [
            'name'   => '重复协议',
            'type'   => CmsCategoryTypeEnum::AGREEMENT->value,
            'slug'   => strtoupper($slug),
            'status' => 1,
        ]);

        $this->assertFailed($duplicate);
    }


    /**
     * 栏目别名不再只服务协议页：填了就原样入库，前台可据此拼栏目地址
     * （导航站的 /sites/writing 就是这条路径）。留空才落 null。
     */
    public function testArticleChannelKeepsSlug(): void
    {
        $add = $this->post('/adminapi/cms.category/add', [
            'name'   => '产品栏目带别名',
            'type'   => CmsCategoryTypeEnum::PRODUCT->value,
            'slug'   => 'should-keep',
            'status' => 1,
        ]);
        $this->assertSuccess($add);

        $detail = $this->get('/adminapi/cms.category/detail', ['id' => $add['data']['id']]);
        $this->assertSuccess($detail);
        $this->assertSame('should-keep', (string) ($detail['data']['slug'] ?? ''));
    }

    /**
     * 协议页别名仍然强制小写，历史行为不变
     */
    public function testAgreementSlugStillLowercased(): void
    {
        $add = $this->post('/adminapi/cms.category/add', [
            'name'   => '隐私条款',
            'type'   => CmsCategoryTypeEnum::AGREEMENT->value,
            'slug'   => 'PrivacyPolicy',
            'status' => 1,
        ]);
        $this->assertSuccess($add);

        $detail = $this->get('/adminapi/cms.category/detail', ['id' => $add['data']['id']]);
        $this->assertSuccess($detail);
        $this->assertSame('privacypolicy', (string) ($detail['data']['slug'] ?? ''));
    }
}
