<?php

declare(strict_types=1);

namespace tests\integration\adminapi\cms;

use tests\HttpTestCase;

/**
 * CMS 标签控制器集成测试
 *
 * 走完整 HTTP 链路：Init → Login → Auth → Controller → Validate → Logic → Model
 */
class CmsTagHttpTest extends HttpTestCase
{
    public function testListsReturnsEmpty(): void
    {
        $response = $this->get('/adminapi/cms.tag/lists', ['page' => 1, 'limit' => 10]);

        $this->assertSuccess($response);
        $this->assertArrayHasKey('lists', $response['data']);
        $this->assertArrayHasKey('count', $response['data']);
    }

    public function testAddTag(): void
    {
        $response = $this->post('/adminapi/cms.tag/add', [
            'name'   => 'HTTP新增标签',
            'sort'   => 10,
            'status' => 1,
        ]);

        $this->assertSuccess($response);
        $this->assertNotEmpty($response['data']['id']);

        $id = $response['data']['id'];

        // 列表能查到
        $lists = $this->get('/adminapi/cms.tag/lists', ['page' => 1, 'limit' => 10]);
        $names = array_column($lists['data']['lists'], 'name');
        $this->assertContains('HTTP新增标签', $names);

        // 详情正确
        $detail = $this->get('/adminapi/cms.tag/detail', ['id' => $id]);
        $this->assertSuccess($detail);
        $this->assertSame('HTTP新增标签', $detail['data']['name']);
        $this->assertSame(10, (int) $detail['data']['sort']);
        $this->assertSame(1, (int) $detail['data']['status']);
    }

    public function testAddWithoutNameFails(): void
    {
        $response = $this->post('/adminapi/cms.tag/add', ['sort' => 0, 'status' => 1]);

        $this->assertFailed($response);
    }

    public function testAddDuplicateNameFails(): void
    {
        $this->post('/adminapi/cms.tag/add', ['name' => '重复HTTP标签', 'status' => 1]);

        $response = $this->post('/adminapi/cms.tag/add', ['name' => '重复HTTP标签', 'status' => 1]);
        $this->assertFailed($response);
    }

    public function testEditTag(): void
    {
        $add = $this->post('/adminapi/cms.tag/add', ['name' => '编辑前HTTP', 'sort' => 1, 'status' => 1]);
        $id  = $add['data']['id'];

        $edit = $this->post('/adminapi/cms.tag/edit', [
            'id'     => $id,
            'name'   => '编辑后HTTP',
            'sort'   => 99,
            'status' => 0,
        ]);
        $this->assertSuccess($edit);

        $detail = $this->get('/adminapi/cms.tag/detail', ['id' => $id]);
        $this->assertSame('编辑后HTTP', $detail['data']['name']);
        $this->assertSame(99, (int) $detail['data']['sort']);
        $this->assertSame(0, (int) $detail['data']['status']);
    }

    public function testUpdateField(): void
    {
        $add = $this->post('/adminapi/cms.tag/add', ['name' => '字段更新HTTP', 'sort' => 1, 'status' => 1]);
        $id  = $add['data']['id'];

        // 单字段更新状态
        $update = $this->post('/adminapi/cms.tag/update', [
            'id'           => $id,
            'update_field' => 'status',
            'update_value' => 0,
        ]);
        $this->assertSuccess($update);

        $detail = $this->get('/adminapi/cms.tag/detail', ['id' => $id]);
        $this->assertSame(0, (int) $detail['data']['status']);
    }

    public function testDeleteTag(): void
    {
        $add = $this->post('/adminapi/cms.tag/add', ['name' => '待删HTTP标签', 'status' => 1]);
        $this->assertSuccess($add);
        $id  = $add['data']['id'];

        $delete = $this->post('/adminapi/cms.tag/delete', ['id' => $id]);
        $this->assertSuccess($delete);

        // 删除后查不到
        $detail = $this->get('/adminapi/cms.tag/detail', ['id' => $id]);
        $this->assertFailed($detail);
    }

    public function testAllReturnsOnlyVisible(): void
    {
        $this->post('/adminapi/cms.tag/add', ['name' => '可见HTTP', 'status' => 1]);
        $this->post('/adminapi/cms.tag/add', ['name' => '隐藏HTTP', 'status' => 0]);
        $response = $this->get('/adminapi/cms.tag/all');
        $this->assertSuccess($response);

        $names = array_column($response['data'], 'name');
        $this->assertContains('可见HTTP', $names);
        $this->assertNotContains('隐藏HTTP', $names);
    }

    public function testStatReturnsCounts(): void
    {
        $this->post('/adminapi/cms.tag/add', ['name' => '统计HTTP标签', 'status' => 1]);

        $response = $this->get('/adminapi/cms.tag/stat');
        $this->assertSuccess($response);
        $this->assertArrayHasKey('total', $response['data']);
    }
}
