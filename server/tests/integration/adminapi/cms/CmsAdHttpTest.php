<?php

declare(strict_types=1);

namespace tests\integration\adminapi\cms;

use tests\HttpTestCase;

/**
 * CMS 广告控制器集成测试
 *
 * 依赖广告位：每个用例先建一个广告位，再在其下操作广告。
 */
class CmsAdHttpTest extends HttpTestCase
{
    /**
     * 创建一个广告位并返回 ID
     */
    private function createPosition(string $code = 'http_ad_pos'): int
    {
        $response = $this->post('/adminapi/cms.adPosition/add', [
            'name'   => '广告位-' . $code,
            'code'   => $code,
            'status' => 1,
        ]);
        $this->assertSuccess($response);

        return (int) $response['data']['id'];
    }

    public function testListsReturnsEmpty(): void
    {
        $response = $this->get('/adminapi/cms.ad/lists', ['page' => 1, 'limit' => 10]);

        $this->assertSuccess($response);
        $this->assertArrayHasKey('lists', $response['data']);
        $this->assertArrayHasKey('count', $response['data']);
    }

    public function testAddAd(): void
    {
        $positionId = $this->createPosition('http_ad_add');

        $response = $this->post('/adminapi/cms.ad/add', [
            'position_id' => $positionId,
            'title'       => 'HTTP新增广告',
            'link_url'    => 'https://example.com',
            'sort'        => 5,
            'status'      => 1,
        ]);

        $this->assertSuccess($response);
        $this->assertNotEmpty($response['data']['id']);

        $id = $response['data']['id'];

        // 列表能查到
        $lists = $this->get('/adminapi/cms.ad/lists', ['page' => 1, 'limit' => 10]);
        $titles = array_column($lists['data']['lists'], 'title');
        $this->assertContains('HTTP新增广告', $titles);

        // 详情正确
        $detail = $this->get('/adminapi/cms.ad/detail', ['id' => $id]);
        $this->assertSuccess($detail);
        $this->assertSame('HTTP新增广告', $detail['data']['title']);
        $this->assertSame($positionId, (int) $detail['data']['position_id']);
        $this->assertSame('https://example.com', $detail['data']['link_url']);
        $this->assertSame(5, (int) $detail['data']['sort']);
        $this->assertSame(1, (int) $detail['data']['status']);
    }

    public function testAddWithoutRequiredFails(): void
    {
        $positionId = $this->createPosition('http_ad_fail');

        // 缺少 position_id / title / status
        $response = $this->post('/adminapi/cms.ad/add', [
            'position_id' => $positionId,
        ]);

        $this->assertFailed($response);
    }

    public function testEditAd(): void
    {
        $positionId = $this->createPosition('http_ad_edit');

        $add = $this->post('/adminapi/cms.ad/add', [
            'position_id' => $positionId,
            'title'       => '编辑前广告',
            'sort'        => 1,
            'status'      => 1,
        ]);
        $id = $add['data']['id'];

        $edit = $this->post('/adminapi/cms.ad/edit', [
            'id'          => $id,
            'position_id' => $positionId,
            'title'       => '编辑后广告',
            'link_url'    => 'https://edited.example.com',
            'sort'        => 88,
            'status'      => 0,
        ]);
        $this->assertSuccess($edit);

        $detail = $this->get('/adminapi/cms.ad/detail', ['id' => $id]);
        $this->assertSame('编辑后广告', $detail['data']['title']);
        $this->assertSame('https://edited.example.com', $detail['data']['link_url']);
        $this->assertSame(88, (int) $detail['data']['sort']);
        $this->assertSame(0, (int) $detail['data']['status']);
    }

    public function testUpdateField(): void
    {
        $positionId = $this->createPosition('http_ad_update');

        $add = $this->post('/adminapi/cms.ad/add', [
            'position_id' => $positionId,
            'title'       => '字段更新广告',
            'sort'        => 1,
            'status'      => 1,
        ]);
        $id = $add['data']['id'];

        // 单字段更新状态
        $update = $this->post('/adminapi/cms.ad/update', [
            'id'           => $id,
            'update_field' => 'status',
            'update_value' => 0,
        ]);
        $this->assertSuccess($update);

        $detail = $this->get('/adminapi/cms.ad/detail', ['id' => $id]);
        $this->assertSame(0, (int) $detail['data']['status']);
    }

    public function testDeleteAd(): void
    {
        $positionId = $this->createPosition('http_ad_delete');

        $add = $this->post('/adminapi/cms.ad/add', [
            'position_id' => $positionId,
            'title'       => '待删广告',
            'status'      => 1,
        ]);
        $this->assertSuccess($add);
        $id = $add['data']['id'];

        $delete = $this->post('/adminapi/cms.ad/delete', ['id' => $id]);
        $this->assertSuccess($delete);

        // 删除后查不到
        $detail = $this->get('/adminapi/cms.ad/detail', ['id' => $id]);
        $this->assertFailed($detail);
    }
}
