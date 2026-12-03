<?php

declare(strict_types=1);

namespace tests\integration\adminapi\cms;

use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\logic\cms\CmsCategoryLogic;
use tests\HttpTestCase;

/**
 * CMS 文章控制器集成测试（草稿 / 定时发布 / 立即发布）
 */
class CmsArticleHttpTest extends HttpTestCase
{
    private function makeCategory(): int
    {
        return CmsCategoryLogic::add([
            'name'   => 'HTTP文章栏目_' . uniqid(),
            'type'   => CmsCategoryTypeEnum::NORMAL->value,
            'status' => 1,
        ])['id'];
    }

    private function addArticle(array $payload): int
    {
        $response = $this->post('/adminapi/cms.article/add', array_merge([
            'cid'     => $this->makeCategory(),
            'title'   => 'HTTP文章_' . uniqid(),
            'content' => '正文',
            'status'  => 1,
        ], $payload));

        $this->assertSuccess($response);

        return (int) $response['data']['id'];
    }

    public function testOptionsContainsDraftAndScheduledStatuses(): void
    {
        $response = $this->get('/adminapi/cms.article/options');

        $this->assertSuccess($response);
        $values = array_column($response['data']['status'], 'value');
        $this->assertContains(0, $values);
        $this->assertContains(1, $values);
        $this->assertContains(2, $values);
        $this->assertContains(3, $values);
    }

    public function testAddDraftIsHiddenFromFront(): void
    {
        $id = $this->addArticle(['status' => 2, 'publish_time' => '']);

        $detail = $this->get('/adminapi/cms.article/detail', ['id' => $id]);
        $this->assertSuccess($detail);
        $this->assertSame(2, (int) $detail['data']['status']);
        $this->assertNull($detail['data']['publish_time']);

        $front = $this->get('/api/cms.article/detail', ['id' => $id]);
        $this->assertSuccess($front);
        $this->assertSame([], $front['data']);
    }

    public function testFutureTimeIsSavedAsScheduled(): void
    {
        $future = date('Y-m-d H:i:s', time() + 3600);
        $id = $this->addArticle(['status' => 1, 'publish_time' => $future]);

        $detail = $this->get('/adminapi/cms.article/detail', ['id' => $id]);
        $this->assertSuccess($detail);
        $this->assertSame(3, (int) $detail['data']['status']);
        $this->assertSame($future, $detail['data']['publish_time']);
    }

    public function testPublishNowMakesDraftVisible(): void
    {
        $id = $this->addArticle(['status' => 2, 'publish_time' => '']);

        $update = $this->post('/adminapi/cms.article/update', [
            'id'           => $id,
            'update_field' => 'status',
            'update_value' => 1,
            'publish_now'  => 1,
        ]);
        $this->assertSuccess($update);

        $detail = $this->get('/adminapi/cms.article/detail', ['id' => $id]);
        $this->assertSame(1, (int) $detail['data']['status']);
        $this->assertLessThanOrEqual(time(), strtotime((string) $detail['data']['publish_time']));

        $front = $this->get('/api/cms.article/detail', ['id' => $id]);
        $this->assertSuccess($front);
        $this->assertSame($id, (int) $front['data']['id']);
    }
}
