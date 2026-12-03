<?php

declare(strict_types=1);

namespace tests\integration\adminapi\cms;

use tests\HttpTestCase;

/**
 * CMS 留言板控制器集成测试（后台管理）
 *
 * 后台无 add 接口，留言由前台免登录提交（/api/cms.guestbook/add），
 * 测试中通过该接口造数据，再验证后台的列表 / 回复 / 删除 / 统计。
 */
class CmsGuestbookHttpTest extends HttpTestCase
{
    /**
     * 通过前台接口提交一条留言，返回 ID
     */
    private function submitGuestbook(string $name = 'HTTP留言人'): int
    {
        $response = $this->post('/api/cms.guestbook/add', [
            'name'    => $name,
            'contact' => '13800138000',
            'content' => '这是一条HTTP集成测试留言',
        ]);
        $this->assertSuccess($response);

        return (int) $response['data']['id'];
    }

    public function testListsReturnsEmpty(): void
    {
        $response = $this->get('/adminapi/cms.guestbook/lists', ['page' => 1, 'limit' => 10]);

        $this->assertSuccess($response);
        $this->assertArrayHasKey('lists', $response['data']);
        $this->assertArrayHasKey('count', $response['data']);
    }

    public function testReplyGuestbook(): void
    {
        $id = $this->submitGuestbook('回复留言人');

        // 回复前状态为待回复（0）
        $before = $this->get('/adminapi/cms.guestbook/detail', ['id' => $id]);
        $this->assertSuccess($before);
        $this->assertSame(0, (int) $before['data']['status']);

        $reply = $this->post('/adminapi/cms.guestbook/reply', [
            'id'    => $id,
            'reply' => '感谢您的留言，这是HTTP测试回复',
        ]);
        $this->assertSuccess($reply);

        // 回复后状态为已回复（1），回复内容与时间写入
        $after = $this->get('/adminapi/cms.guestbook/detail', ['id' => $id]);
        $this->assertSame(1, (int) $after['data']['status']);
        $this->assertSame('感谢您的留言，这是HTTP测试回复', $after['data']['reply']);
        $this->assertNotEmpty($after['data']['reply_time']);
    }

    public function testReplyWithoutContentFails(): void
    {
        $id = $this->submitGuestbook('回复失败留言人');

        // 缺少 reply 字段
        $response = $this->post('/adminapi/cms.guestbook/reply', ['id' => $id]);

        $this->assertFailed($response);
    }

    public function testReplyNonExistentFails(): void
    {
        $response = $this->post('/adminapi/cms.guestbook/reply', [
            'id'    => 999999,
            'reply' => '回复不存在的留言',
        ]);

        $this->assertFailed($response);
    }

    public function testDeleteGuestbook(): void
    {
        $id = $this->submitGuestbook('待删留言人');

        $delete = $this->post('/adminapi/cms.guestbook/delete', ['id' => $id]);
        $this->assertSuccess($delete);

        // 删除后查不到
        $detail = $this->get('/adminapi/cms.guestbook/detail', ['id' => $id]);
        $this->assertFailed($detail);
    }

    public function testStatReturnsCounts(): void
    {
        $this->submitGuestbook('统计留言人');

        $response = $this->get('/adminapi/cms.guestbook/stat');
        $this->assertSuccess($response);
        $this->assertArrayHasKey('total', $response['data']);
        $this->assertArrayHasKey('pending', $response['data']);
        $this->assertArrayHasKey('replied', $response['data']);
    }
}
