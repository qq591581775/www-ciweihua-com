<?php

declare(strict_types=1);

namespace tests\integration\adminapi\cms;

use tests\HttpTestCase;

/**
 * CMS 友情链接控制器集成测试
 */
class CmsLinkHttpTest extends HttpTestCase
{
    public function testListsReturnsEmpty(): void
    {
        $response = $this->get('/adminapi/cms.link/lists', ['page' => 1, 'limit' => 10]);

        $this->assertSuccess($response);
        $this->assertArrayHasKey('lists', $response['data']);
        $this->assertArrayHasKey('count', $response['data']);
    }

    public function testAddLink(): void
    {
        $response = $this->post('/adminapi/cms.link/add', [
            'name'        => 'HTTP友链',
            'url'         => 'https://example.com',
            'group_name'  => '合作伙伴',
            'description' => '测试友情链接',
            'sort'        => 10,
            'status'      => 1,
        ]);

        $this->assertSuccess($response);
        $this->assertNotEmpty($response['data']['id']);

        $id = $response['data']['id'];

        // 列表能查到
        $lists = $this->get('/adminapi/cms.link/lists', ['page' => 1, 'limit' => 10]);
        $names = array_column($lists['data']['lists'], 'name');
        $this->assertContains('HTTP友链', $names);

        // 详情正确
        $detail = $this->get('/adminapi/cms.link/detail', ['id' => $id]);
        $this->assertSuccess($detail);
        $this->assertSame('HTTP友链', $detail['data']['name']);
        $this->assertSame('https://example.com', $detail['data']['url']);
        $this->assertSame('合作伙伴', $detail['data']['group_name']);
        $this->assertSame(10, (int) $detail['data']['sort']);
        $this->assertSame(1, (int) $detail['data']['status']);
    }

    public function testAddWithoutRequiredFails(): void
    {
        // 缺少 name / url / status
        $response = $this->post('/adminapi/cms.link/add', ['group_name' => '测试']);

        $this->assertFailed($response);
    }

    public function testEditLink(): void
    {
        $add = $this->post('/adminapi/cms.link/add', [
            'name'   => '编辑前友链',
            'url'    => 'https://before.example.com',
            'sort'   => 1,
            'status' => 1,
        ]);
        $id = $add['data']['id'];

        $edit = $this->post('/adminapi/cms.link/edit', [
            'id'          => $id,
            'name'        => '编辑后友链',
            'url'         => 'https://after.example.com',
            'group_name'  => '新分组',
            'description' => '更新后的描述',
            'sort'        => 99,
            'status'      => 0,
        ]);
        $this->assertSuccess($edit);

        $detail = $this->get('/adminapi/cms.link/detail', ['id' => $id]);
        $this->assertSame('编辑后友链', $detail['data']['name']);
        $this->assertSame('https://after.example.com', $detail['data']['url']);
        $this->assertSame('新分组', $detail['data']['group_name']);
        $this->assertSame(99, (int) $detail['data']['sort']);
        $this->assertSame(0, (int) $detail['data']['status']);
    }

    public function testUpdateField(): void
    {
        $add = $this->post('/adminapi/cms.link/add', [
            'name'   => '字段更新友链',
            'url'    => 'https://update.example.com',
            'sort'   => 1,
            'status' => 1,
        ]);
        $id = $add['data']['id'];

        // 单字段更新状态
        $update = $this->post('/adminapi/cms.link/update', [
            'id'           => $id,
            'update_field' => 'status',
            'update_value' => 0,
        ]);
        $this->assertSuccess($update);

        $detail = $this->get('/adminapi/cms.link/detail', ['id' => $id]);
        $this->assertSame(0, (int) $detail['data']['status']);
    }

    public function testDeleteLink(): void
    {
        $add = $this->post('/adminapi/cms.link/add', [
            'name'   => '待删友链',
            'url'    => 'https://delete.example.com',
            'status' => 1,
        ]);
        $this->assertSuccess($add);
        $id = $add['data']['id'];

        $delete = $this->post('/adminapi/cms.link/delete', ['id' => $id]);
        $this->assertSuccess($delete);

        // 删除后查不到
        $detail = $this->get('/adminapi/cms.link/detail', ['id' => $id]);
        $this->assertFailed($detail);
    }

    public function testStatReturnsCounts(): void
    {
        $this->post('/adminapi/cms.link/add', [
            'name'   => '统计友链',
            'url'    => 'https://stat.example.com',
            'status' => 1,
        ]);

        $response = $this->get('/adminapi/cms.link/stat');
        $this->assertSuccess($response);
        $this->assertArrayHasKey('total', $response['data']);
        $this->assertArrayHasKey('show', $response['data']);
    }
}
