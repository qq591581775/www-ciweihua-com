<?php

declare(strict_types=1);

namespace tests\integration\adminapi\cms;

use tests\HttpTestCase;

/**
 * CMS 广告位控制器集成测试
 *
 * 走完整 HTTP 链路：Init → Login → Auth → Controller → Validate → Logic → Model
 */
class CmsAdPositionHttpTest extends HttpTestCase
{
    public function testListsReturnsEmpty(): void
    {
        $response = $this->get('/adminapi/cms.adPosition/lists', ['page' => 1, 'limit' => 10]);

        $this->assertSuccess($response);
        $this->assertArrayHasKey('lists', $response['data']);
        $this->assertArrayHasKey('count', $response['data']);
    }

    public function testAddPosition(): void
    {
        $response = $this->post('/adminapi/cms.adPosition/add', [
            'name'   => 'HTTP广告位',
            'code'   => 'http_banner',
            'width'  => 1920,
            'height' => 600,
            'sort'   => 10,
            'status' => 1,
        ]);

        $this->assertSuccess($response);
        $this->assertNotEmpty($response['data']['id']);

        $id = $response['data']['id'];

        // 列表能查到
        $lists = $this->get('/adminapi/cms.adPosition/lists', ['page' => 1, 'limit' => 10]);
        $names = array_column($lists['data']['lists'], 'name');
        $this->assertContains('HTTP广告位', $names);

        // 详情正确
        $detail = $this->get('/adminapi/cms.adPosition/detail', ['id' => $id]);
        $this->assertSuccess($detail);
        $this->assertSame('HTTP广告位', $detail['data']['name']);
        $this->assertSame('http_banner', $detail['data']['code']);
        $this->assertSame(1920, (int) $detail['data']['width']);
        $this->assertSame(600, (int) $detail['data']['height']);
        $this->assertSame(10, (int) $detail['data']['sort']);
        $this->assertSame(1, (int) $detail['data']['status']);
    }

    public function testAddWithoutRequiredFails(): void
    {
        // 缺少 name / code / status
        $response = $this->post('/adminapi/cms.adPosition/add', ['width' => 100, 'height' => 100]);

        $this->assertFailed($response);
    }

    public function testAddDuplicateCodeFails(): void
    {
        $this->post('/adminapi/cms.adPosition/add', [
            'name'   => '重复广告位',
            'code'   => 'http_dup',
            'status' => 1,
        ]);

        $response = $this->post('/adminapi/cms.adPosition/add', [
            'name'   => '重复广告位2',
            'code'   => 'http_dup',
            'status' => 1,
        ]);
        $this->assertFailed($response);
    }

    public function testEditPosition(): void
    {
        $add = $this->post('/adminapi/cms.adPosition/add', [
            'name'   => '编辑前广告位',
            'code'   => 'http_edit_before',
            'width'  => 100,
            'height' => 100,
            'sort'   => 1,
            'status' => 1,
        ]);
        $id = $add['data']['id'];

        $edit = $this->post('/adminapi/cms.adPosition/edit', [
            'id'     => $id,
            'name'   => '编辑后广告位',
            'code'   => 'http_edit_after',
            'width'  => 800,
            'height' => 400,
            'sort'   => 99,
            'status' => 0,
        ]);
        $this->assertSuccess($edit);

        $detail = $this->get('/adminapi/cms.adPosition/detail', ['id' => $id]);
        $this->assertSame('编辑后广告位', $detail['data']['name']);
        $this->assertSame('http_edit_after', $detail['data']['code']);
        $this->assertSame(800, (int) $detail['data']['width']);
        $this->assertSame(400, (int) $detail['data']['height']);
        $this->assertSame(99, (int) $detail['data']['sort']);
        $this->assertSame(0, (int) $detail['data']['status']);
    }

    public function testDeletePosition(): void
    {
        $add = $this->post('/adminapi/cms.adPosition/add', [
            'name'   => '待删广告位',
            'code'   => 'http_delete',
            'status' => 1,
        ]);
        $this->assertSuccess($add);
        $id = $add['data']['id'];

        $delete = $this->post('/adminapi/cms.adPosition/delete', ['id' => $id]);
        $this->assertSuccess($delete);

        // 删除后查不到
        $detail = $this->get('/adminapi/cms.adPosition/detail', ['id' => $id]);
        $this->assertFailed($detail);
    }

    public function testAllReturnsOnlyVisible(): void
    {
        $this->post('/adminapi/cms.adPosition/add', [
            'name'   => '可见广告位',
            'code'   => 'http_visible',
            'status' => 1,
        ]);
        $this->post('/adminapi/cms.adPosition/add', [
            'name'   => '隐藏广告位',
            'code'   => 'http_hidden',
            'status' => 0,
        ]);

        $response = $this->get('/adminapi/cms.adPosition/all');
        $this->assertSuccess($response);

        $names = array_column($response['data'], 'name');
        $this->assertContains('可见广告位', $names);
        $this->assertNotContains('隐藏广告位', $names);
    }

    public function testStatReturnsCounts(): void
    {
        $this->post('/adminapi/cms.adPosition/add', [
            'name'   => '统计广告位',
            'code'   => 'http_stat',
            'status' => 1,
        ]);

        $response = $this->get('/adminapi/cms.adPosition/stat');
        $this->assertSuccess($response);
        $this->assertArrayHasKey('total', $response['data']);
        $this->assertArrayHasKey('show', $response['data']);
    }
}
