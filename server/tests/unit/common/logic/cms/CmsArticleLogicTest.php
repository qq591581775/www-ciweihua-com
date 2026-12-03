<?php

declare(strict_types=1);

namespace tests\unit\common\logic\cms;

use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\logic\cms\CmsArticleLogic;
use app\common\logic\cms\CmsCategoryLogic;
use app\common\logic\cms\CmsTagLogic;
use app\common\model\cms\CmsArticle;
use tests\TestCase;

class CmsArticleLogicTest extends TestCase
{
    private function makeCategory(): int
    {
        return CmsCategoryLogic::add([
            'name'   => '测试栏目_' . uniqid(),
            'type'   => CmsCategoryTypeEnum::NORMAL->value,
            'status' => 1,
        ])['id'];
    }

    public function testAddEditDelete(): void
    {
        $cid = $this->makeCategory();

        $id = CmsArticleLogic::add([
            'cid'     => $cid,
            'title'   => '测试文章',
            'content' => '文章正文',
            'status'  => 1,
            'is_top'  => 1,
        ])['id'];

        $article = CmsArticle::find($id);
        $this->assertSame('测试文章', $article->title);
        $this->assertSame(1, (int) $article->is_top);

        CmsArticleLogic::edit(['id' => $id, 'cid' => $cid, 'title' => '改后标题', 'content' => '新正文', 'status' => 1]);
        $this->assertSame('改后标题', CmsArticle::find($id)->title);

        CmsArticleLogic::delete(['id' => $id]);
        $this->assertNull(CmsArticle::find($id));
    }

    public function testDetailReturnsTagsAndClickCount(): void
    {
        $cid = $this->makeCategory();
        $id = CmsArticleLogic::add([
            'cid'            => $cid,
            'title'          => '详情文章',
            'content'        => '正文',
            'click_virtual'  => 100,
            'status'         => 1,
        ])['id'];

        $detail = CmsArticleLogic::detail(['id' => $id]);
        $this->assertSame(100, $detail['click_count']);
        $this->assertIsArray($detail['tags']);
        $this->assertIsArray($detail['tag_ids']);
    }

    public function testUpdateSingleField(): void
    {
        $cid = $this->makeCategory();
        $id = CmsArticleLogic::add(['cid' => $cid, 'title' => '单字段', 'content' => 'x', 'status' => 1])['id'];

        (new CmsArticleLogic())->update(['id' => $id, 'update_field' => 'is_recommend', 'update_value' => 1]);
        $this->assertSame(1, (int) CmsArticle::find($id)->is_recommend);
    }

    public function testStatCountsTotalAndShow(): void
    {
        $cid = $this->makeCategory();
        CmsArticleLogic::add(['cid' => $cid, 'title' => '统计文', 'content' => 'x', 'status' => 1]);

        $stat = CmsArticleLogic::stat();

        $this->assertGreaterThanOrEqual(1, $stat['total']);
        $this->assertGreaterThanOrEqual(1, $stat['show']);
    }

    public function testListsFiltersByTitleAndCategory(): void
    {
        $cid = $this->makeCategory();
        CmsArticleLogic::add(['cid' => $cid, 'title' => '夏日特辑', 'content' => 'x', 'status' => 1]);
        CmsArticleLogic::add(['cid' => $cid, 'title' => '冬日特辑', 'content' => 'x', 'status' => 1]);

        $result = (new CmsArticleLogic())->lists(['title' => '夏日', 'cid' => $cid]);

        $this->assertCount(1, $result['lists']);
        $this->assertSame('夏日特辑', $result['lists'][0]['title']);
        $this->assertArrayHasKey('category_name', $result['lists'][0]);
        $this->assertArrayHasKey('comment_count', $result['lists'][0]);
        $this->assertArrayHasKey('click_count', $result['lists'][0]);
    }

    public function testListsWithParentCategoryIncludesChildren(): void
    {
        $pid = CmsCategoryLogic::add(['name' => '父栏目_' . uniqid(), 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];
        $cid = CmsCategoryLogic::add(['name' => '子栏目_' . uniqid(), 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1, 'pid' => $pid])['id'];
        CmsArticleLogic::add(['cid' => $cid, 'title' => '子栏文章', 'content' => 'x', 'status' => 1]);

        // 按父栏目筛，子栏目的文章也要出来
        $result = (new CmsArticleLogic())->lists(['cid' => $pid]);

        $this->assertCount(1, $result['lists']);
        $this->assertSame('子栏文章', $result['lists'][0]['title']);
    }

    public function testFrontListsOnlyVisibleArticlesInVisibleCategory(): void
    {
        $cid = $this->makeCategory();
        CmsArticleLogic::add(['cid' => $cid, 'title' => '前台可见', 'content' => 'x', 'status' => 1]);
        CmsArticleLogic::add(['cid' => $cid, 'title' => '前台隐藏', 'content' => 'x', 'status' => 0]);

        $result = (new CmsArticleLogic())->frontLists([]);

        $titles = array_column($result['lists'], 'title');
        $this->assertContains('前台可见', $titles);
        $this->assertNotContains('前台隐藏', $titles);
    }

    public function testFrontListsHiddenCategoryReturnsEmpty(): void
    {
        $cid = CmsCategoryLogic::add(['name' => '隐藏栏目_' . uniqid(), 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 0])['id'];
        CmsArticleLogic::add(['cid' => $cid, 'title' => '隐藏栏文章', 'content' => 'x', 'status' => 1]);

        $result = (new CmsArticleLogic())->frontLists(['cid' => $cid]);

        $this->assertSame([], $result['lists']);
        $this->assertSame(0, $result['count']);
    }

    public function testFrontListsWithKeyword(): void
    {
        $cid = $this->makeCategory();
        CmsArticleLogic::add(['cid' => $cid, 'title' => '专属关键词文章', 'content' => 'x', 'status' => 1]);

        $result = (new CmsArticleLogic())->frontLists(['keyword' => '专属关键词']);

        $this->assertCount(1, $result['lists']);
    }

    public function testFrontDetailIncrementsClick(): void
    {
        $cid = $this->makeCategory();
        $id = CmsArticleLogic::add(['cid' => $cid, 'title' => '点击统计', 'content' => 'x', 'status' => 1])['id'];

        $before = (int) CmsArticle::find($id)->click_actual;
        (new CmsArticleLogic())->frontDetail($id);

        $this->assertSame($before + 1, (int) CmsArticle::find($id)->click_actual);
    }

    public function testFrontDetailHiddenCategoryReturnsEmpty(): void
    {
        $cid = CmsCategoryLogic::add(['name' => '隐藏详情栏_' . uniqid(), 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 0])['id'];
        $id = CmsArticleLogic::add(['cid' => $cid, 'title' => '隐藏详情', 'content' => 'x', 'status' => 1])['id'];

        $this->assertSame([], (new CmsArticleLogic())->frontDetail($id));
    }

    public function testFrontDetailOfflineArticleReturnsEmpty(): void
    {
        $cid = $this->makeCategory();
        $id = CmsArticleLogic::add(['cid' => $cid, 'title' => '下线详情', 'content' => 'x', 'status' => 0])['id'];

        $this->assertSame([], (new CmsArticleLogic())->frontDetail($id));
    }

    public function testFrontDetailReturnsContentAndTags(): void
    {
        $cid = $this->makeCategory();
        $id = CmsArticleLogic::add(['cid' => $cid, 'title' => '前台详情', 'content' => '完整正文', 'status' => 1])['id'];

        $data = (new CmsArticleLogic())->frontDetail($id);

        $this->assertSame('完整正文', $data['content']);
        $this->assertArrayHasKey('comment_count', $data);
        $this->assertArrayHasKey('category_name', $data);
    }

    public function testDraftIsHiddenFromFrontUntilPublished(): void
    {
        $cid = $this->makeCategory();
        $title = '草稿文章_' . uniqid();
        $id = CmsArticleLogic::add([
            'cid'    => $cid,
            'title'  => $title,
            'content' => '草稿正文',
            'status' => 2,
        ])['id'];

        $this->assertSame(2, (int) CmsArticle::find($id)->status);
        $this->assertNotContains($title, array_column((new CmsArticleLogic())->frontLists([])['lists'], 'title'));
        $this->assertSame([], (new CmsArticleLogic())->frontDetail($id));

        (new CmsArticleLogic())->update([
            'id'            => $id,
            'update_field'  => 'status',
            'update_value'  => 1,
            'publish_now'   => 1,
        ]);

        $article = CmsArticle::find($id);
        $this->assertSame(1, (int) $article->status);
        $this->assertLessThanOrEqual(time(), strtotime((string) $article->publish_time));
        $this->assertSame('草稿正文', (new CmsArticleLogic())->frontDetail($id)['content']);
    }

    public function testFuturePublishTimeBecomesScheduled(): void
    {
        $cid = $this->makeCategory();
        $future = date('Y-m-d H:i:s', time() + 3600);
        $id = CmsArticleLogic::add([
            'cid'          => $cid,
            'title'        => '定时文章_' . uniqid(),
            'content'      => '定时正文',
            'status'       => 1,
            'publish_time' => $future,
        ])['id'];

        $article = CmsArticle::find($id);
        $this->assertSame(3, (int) $article->status);
        $this->assertSame($future, $article->publish_time);
        $this->assertSame([], (new CmsArticleLogic())->frontDetail($id));
    }

    public function testPublishDueTurnsScheduledArticleOnline(): void
    {
        $cid = $this->makeCategory();
        $id = CmsArticleLogic::add([
            'cid'          => $cid,
            'title'        => '到期文章_' . uniqid(),
            'content'      => '到期正文',
            'status'       => 3,
            'publish_time' => date('Y-m-d H:i:s', time() + 3600),
        ])['id'];

        // 直接把时间拨到过去，模拟计划任务已经到点
        CmsArticle::where('id', $id)->update([
            'publish_time' => date('Y-m-d H:i:s', time() - 60),
        ]);

        $this->assertGreaterThanOrEqual(1, CmsArticleLogic::publishDue());
        $this->assertSame(1, (int) CmsArticle::find($id)->status);
        $this->assertSame('到期正文', (new CmsArticleLogic())->frontDetail($id)['content']);
    }

    public function testFrontDetailReturnsSameCategoryRelated(): void
    {
        $cid = $this->makeCategory();
        $id = CmsArticleLogic::add(['cid' => $cid, 'title' => '当前文章', 'content' => 'x', 'status' => 1])['id'];
        CmsArticleLogic::add(['cid' => $cid, 'title' => '同栏推荐一', 'content' => 'x', 'status' => 1]);
        CmsArticleLogic::add(['cid' => $cid, 'title' => '同栏推荐二', 'content' => 'x', 'status' => 1]);
        CmsArticleLogic::add(['cid' => $cid, 'title' => '同栏草稿', 'content' => 'x', 'status' => 2]);

        $data = (new CmsArticleLogic())->frontDetail($id);
        $titles = array_column($data['related'], 'title');

        $this->assertContains('同栏推荐一', $titles);
        $this->assertContains('同栏推荐二', $titles);
        $this->assertNotContains('当前文章', $titles);
        $this->assertNotContains('同栏草稿', $titles);
        $this->assertArrayHasKey('image_desc', $data['related'][0]);
    }

    public function testFrontDetailFillsRelatedBySharedTag(): void
    {
        $cid        = $this->makeCategory();
        $otherCid   = $this->makeCategory();
        $tagId      = CmsTagLogic::add(['name' => '相关标签_' . uniqid(), 'status' => 1])['id'];
        $id         = CmsArticleLogic::add(['cid' => $cid, 'title' => '标签当前文', 'content' => 'x', 'status' => 1])['id'];
        $otherId    = CmsArticleLogic::add(['cid' => $otherCid, 'title' => '标签关联文', 'content' => 'x', 'status' => 1])['id'];
        CmsTagLogic::syncArticleTags($id, [$tagId]);
        CmsTagLogic::syncArticleTags($otherId, [$tagId]);

        $titles = array_column((new CmsArticleLogic())->frontDetail($id)['related'], 'title');

        $this->assertContains('标签关联文', $titles);
    }

    public function testStatCountsDraftAndScheduled(): void
    {
        $cid = $this->makeCategory();
        CmsArticleLogic::add(['cid' => $cid, 'title' => '统计草稿', 'content' => 'x', 'status' => 2]);
        CmsArticleLogic::add([
            'cid'          => $cid,
            'title'        => '统计定时',
            'content'      => 'x',
            'status'       => 3,
            'publish_time' => date('Y-m-d H:i:s', time() + 3600),
        ]);

        $stat = CmsArticleLogic::stat();

        $this->assertGreaterThanOrEqual(1, $stat['draft']);
        $this->assertGreaterThanOrEqual(1, $stat['scheduled']);
    }
}
