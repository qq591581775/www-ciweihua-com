<?php

declare(strict_types=1);

namespace tests\unit\common\logic\cms;

use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\logic\cms\CmsArticleLogic;
use app\common\logic\cms\CmsCategoryLogic;
use app\common\logic\cms\CmsTagLogic;
use app\common\model\cms\CmsArticle;
use app\common\model\cms\CmsArticleTag;
use app\common\model\cms\CmsTag;
use tests\TestCase;

class CmsTagLogicTest extends TestCase
{
    public function testAddTag(): void
    {
        $result = CmsTagLogic::add(['name' => '测试标签', 'sort' => 10, 'status' => 1]);

        $this->assertNotEmpty($result['id']);

        $tag = CmsTag::find($result['id']);
        $this->assertSame('测试标签', $tag->name);
        $this->assertSame(10, (int) $tag->sort);
        $this->assertSame(1, (int) $tag->status);
    }

    public function testAddDuplicateNameThrows(): void
    {
        CmsTagLogic::add(['name' => '重复标签']);

        $this->expectException(\app\common\exception\BusinessException::class);
        CmsTagLogic::add(['name' => '重复标签']);
    }

    public function testEditTag(): void
    {
        $result = CmsTagLogic::add(['name' => '编辑前']);
        $id = $result['id'];

        CmsTagLogic::edit(['id' => $id, 'name' => '编辑后', 'sort' => 5, 'status' => 0]);

        $tag = CmsTag::find($id);
        $this->assertSame('编辑后', $tag->name);
        $this->assertSame(5, (int) $tag->sort);
        $this->assertSame(0, (int) $tag->status);
    }

    public function testDeleteTagCleansRelation(): void
    {
        $tag = CmsTagLogic::add(['name' => '待删标签']);
        $tagId = $tag['id'];

        // 创建文章并绑定标签
        $article = CmsArticleLogic::add([
            'cid' => 1,
            'title' => '测试文章标签',
            'content' => '正文',
            'status' => 1,
            'tag_ids' => [$tagId],
        ]);
        $this->assertSame(1, CmsArticleTag::where('tag_id', $tagId)->count());

        CmsTagLogic::delete(['id' => $tagId]);

        $this->assertTrue(CmsTag::findOrEmpty($tagId)->isEmpty());
        $this->assertSame(0, CmsArticleTag::where('tag_id', $tagId)->count());
    }

    public function testSyncArticleTags(): void
    {
        $tag1 = CmsTagLogic::add(['name' => '标签A'])['id'];
        $tag2 = CmsTagLogic::add(['name' => '标签B'])['id'];

        $articleId = CmsArticleLogic::add([
            'cid' => 1,
            'title' => '多标签文章',
            'content' => '正文',
            'status' => 1,
            'tag_ids' => [$tag1, $tag2],
        ])['id'];

        $tags = CmsTagLogic::tagsByArticle($articleId);
        $this->assertCount(2, $tags);
        $this->assertSame([$tag1, $tag2], array_column($tags, 'id'));

        // 编辑时只保留 tag1
        CmsArticleLogic::edit([
            'id' => $articleId,
            'cid' => 1,
            'title' => '多标签文章',
            'content' => '正文',
            'status' => 1,
            'tag_ids' => [$tag1],
        ]);

        $tags = CmsTagLogic::tagsByArticle($articleId);
        $this->assertCount(1, $tags);
        $this->assertSame($tag1, $tags[0]['id']);
    }

    public function testAllReturnsOnlyVisible(): void
    {
        CmsTagLogic::add(['name' => '可见标签', 'status' => 1]);
        CmsTagLogic::add(['name' => '隐藏标签', 'status' => 0]);

        $all = CmsTagLogic::all();
        $names = array_column($all, 'name');

        $this->assertContains('可见标签', $names);
        $this->assertNotContains('隐藏标签', $names);
    }

    public function testFrontListOnlyCountsVisibleArticlesAndCategories(): void
    {
        $visibleCid = CmsCategoryLogic::add([
            'name'   => '前台可见栏目_' . uniqid(),
            'type'   => CmsCategoryTypeEnum::NORMAL->value,
            'status' => 1,
        ])['id'];
        $hiddenCid = CmsCategoryLogic::add([
            'name'   => '前台隐藏栏目_' . uniqid(),
            'type'   => CmsCategoryTypeEnum::NORMAL->value,
            'status' => 0,
        ])['id'];

        $visibleName = '前台可见标签_' . uniqid();
        $hiddenName  = '前台隐藏标签_' . uniqid();
        $visibleTag  = CmsTagLogic::add(['name' => $visibleName, 'status' => 1])['id'];
        $hiddenTag   = CmsTagLogic::add(['name' => $hiddenName, 'status' => 1])['id'];

        CmsArticleLogic::add([
            'cid'     => $visibleCid,
            'title'   => '可见标签文章',
            'content' => 'x',
            'status'  => 1,
            'tag_ids' => [$visibleTag],
        ]);
        // 文章在线但栏目隐藏：标签不应出现在前台标签云
        CmsArticleLogic::add([
            'cid'     => $hiddenCid,
            'title'   => '隐藏栏目文章',
            'content' => 'x',
            'status'  => 1,
            'tag_ids' => [$hiddenTag],
        ]);

        $front = CmsTagLogic::frontList();
        $names = array_column($front, 'name');

        $this->assertContains($visibleName, $names);
        $this->assertNotContains($hiddenName, $names);
    }
}
