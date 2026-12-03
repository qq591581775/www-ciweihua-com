<?php

declare(strict_types=1);

namespace tests\unit\common\logic\cms;

use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\enum\cms\CmsAuditStatusEnum;
use app\common\logic\cms\CmsArticleLogic;
use app\common\logic\cms\CmsCategoryLogic;
use app\common\logic\cms\CmsCommentLogic;
use app\common\model\cms\CmsComment;
use app\common\model\user\User;
use tests\TestCase;

class CmsCommentLogicTest extends TestCase
{
    private function makeArticle(): int
    {
        $cid = CmsCategoryLogic::add(['name' => '评论文测栏目_' . uniqid(), 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];
        return CmsArticleLogic::add([
            'cid'        => $cid,
            'title'      => '评论文测',
            'content'    => 'x',
            'is_comment' => 1,
            'status'     => 1,
        ])['id'];
    }

    private function makeUser(): int
    {
        $sn = 'UT' . substr(uniqid(), -8);
        return (int) User::create([
            'sn'       => $sn,
            'username' => 'ut_' . $sn,
            'nickname' => '昵称_' . $sn,
            'password' => password_hash('123456', PASSWORD_DEFAULT),
            'status'   => 1,
        ])->id;
    }

    public function testAuditPass(): void
    {
        $articleId = $this->makeArticle();
        $userId    = $this->makeUser();

        $commentId = CmsCommentLogic::frontAdd($userId, [
            'article_id' => $articleId,
            'content'    => '待审核评论',
        ])['id'];

        CmsCommentLogic::audit([
            'id'           => $commentId,
            'audit_status' => CmsAuditStatusEnum::PASSED->value,
        ]);

        $this->assertSame(
            CmsAuditStatusEnum::PASSED->value,
            (int) CmsComment::find($commentId)->audit_status
        );
    }

    public function testAuditRejectWithoutRemarkThrows(): void
    {
        $articleId = $this->makeArticle();
        $userId    = $this->makeUser();

        $commentId = CmsCommentLogic::frontAdd($userId, [
            'article_id' => $articleId,
            'content'    => '驳回评论',
        ])['id'];

        $this->expectException(\app\common\exception\BusinessException::class);
        CmsCommentLogic::audit([
            'id'           => $commentId,
            'audit_status' => CmsAuditStatusEnum::REJECTED->value,
        ]);
    }

    public function testAuditRejectWithRemark(): void
    {
        $articleId = $this->makeArticle();
        $userId    = $this->makeUser();

        $commentId = CmsCommentLogic::frontAdd($userId, [
            'article_id' => $articleId,
            'content'    => '驳回评论',
        ])['id'];

        CmsCommentLogic::audit([
            'id'            => $commentId,
            'audit_status'  => CmsAuditStatusEnum::REJECTED->value,
            'audit_remark'  => '内容不当',
        ]);

        $comment = CmsComment::find($commentId);
        $this->assertSame(CmsAuditStatusEnum::REJECTED->value, (int) $comment->audit_status);
        $this->assertSame('内容不当', $comment->audit_remark);
    }

    public function testFrontAddToClosedCommentThrows(): void
    {
        $cid = CmsCategoryLogic::add(['name' => '关闭评论栏目_' . uniqid(), 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];
        $articleId = CmsArticleLogic::add([
            'cid'        => $cid,
            'title'      => '关评文章',
            'content'    => 'x',
            'is_comment' => 0,
            'status'     => 1,
        ])['id'];

        $userId = $this->makeUser();

        $this->expectException(\app\common\exception\BusinessException::class);
        CmsCommentLogic::frontAdd($userId, [
            'article_id' => $articleId,
            'content'    => '评论',
        ]);
    }

    public function testFrontAddReplyWithPid(): void
    {
        $articleId = $this->makeArticle();
        $userId    = $this->makeUser();

        $parentId = CmsCommentLogic::frontAdd($userId, [
            'article_id' => $articleId,
            'content'    => '父评论',
        ])['id'];

        $replyId = CmsCommentLogic::frontAdd($userId, [
            'article_id' => $articleId,
            'content'    => '回复',
            'pid'        => $parentId,
        ])['id'];

        $this->assertSame($parentId, (int) CmsComment::find($replyId)->pid);
    }

    public function testFrontAddToOfflineArticleThrows(): void
    {
        $cid = CmsCategoryLogic::add(['name' => '下线文章栏目_' . uniqid(), 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];
        $articleId = CmsArticleLogic::add([
            'cid'        => $cid,
            'title'      => '下线文章',
            'content'    => 'x',
            'is_comment' => 1,
            'status'     => 0,
        ])['id'];

        $userId = $this->makeUser();

        $this->expectException(\app\common\exception\BusinessException::class);
        CmsCommentLogic::frontAdd($userId, [
            'article_id' => $articleId,
            'content'    => '评论',
        ]);
    }

    public function testListsFiltersByArticleAndStatus(): void
    {
        $articleId = $this->makeArticle();
        $userId    = $this->makeUser();

        CmsCommentLogic::frontAdd($userId, ['article_id' => $articleId, 'content' => '待审评论']);
        $commentId = CmsCommentLogic::frontAdd($userId, ['article_id' => $articleId, 'content' => '通过评论'])['id'];
        CmsCommentLogic::audit(['id' => $commentId, 'audit_status' => CmsAuditStatusEnum::PASSED->value]);

        $result = (new CmsCommentLogic())->lists(['article_id' => $articleId]);

        $this->assertGreaterThanOrEqual(2, $result['count']);
        $this->assertArrayHasKey('extend', $result);
        $this->assertArrayHasKey('username', $result['lists'][0]);
        $this->assertArrayHasKey('article_title', $result['lists'][0]);
    }

    public function testListsFilteredByUserName(): void
    {
        $articleId = $this->makeArticle();
        $userId    = $this->makeUser();

        CmsCommentLogic::frontAdd($userId, ['article_id' => $articleId, 'content' => '我的评论']);

        $user = User::find($userId);
        $result = (new CmsCommentLogic())->lists(['user_name' => $user->username]);

        $this->assertGreaterThanOrEqual(1, $result['count']);
    }

    public function testListsFilterByAuditStatus(): void
    {
        $articleId = $this->makeArticle();
        $userId    = $this->makeUser();

        CmsCommentLogic::frontAdd($userId, ['article_id' => $articleId, 'content' => '待审']);

        $result = (new CmsCommentLogic())->lists(['audit_status' => CmsAuditStatusEnum::PENDING->value]);

        $this->assertGreaterThanOrEqual(1, $result['count']);
    }

    public function testFrontListsOnlyPassed(): void
    {
        $articleId = $this->makeArticle();
        $userId    = $this->makeUser();

        CmsCommentLogic::frontAdd($userId, ['article_id' => $articleId, 'content' => '待审评论']);
        $passId = CmsCommentLogic::frontAdd($userId, ['article_id' => $articleId, 'content' => '通过评论'])['id'];
        CmsCommentLogic::audit(['id' => $passId, 'audit_status' => CmsAuditStatusEnum::PASSED->value]);

        $result = (new CmsCommentLogic())->frontLists(['article_id' => $articleId]);

        $this->assertSame(1, $result['count']);
        $this->assertSame('通过评论', $result['lists'][0]['content']);
        $this->assertArrayHasKey('username', $result['lists'][0]);
    }

    public function testFrontListsEmptyWhenNoArticle(): void
    {
        $result = (new CmsCommentLogic())->frontLists(['article_id' => 0]);

        $this->assertSame([], $result['lists']);
        $this->assertSame(0, $result['count']);
    }

    public function testDetailReturnsCommentWithArticleTitle(): void
    {
        $articleId = $this->makeArticle();
        $userId    = $this->makeUser();
        $commentId = CmsCommentLogic::frontAdd($userId, ['article_id' => $articleId, 'content' => '详情评论'])['id'];

        $data = CmsCommentLogic::detail(['id' => $commentId]);

        $this->assertSame('详情评论', $data['content']);
        $this->assertSame('评论文测', $data['article_title']);
        $this->assertSame($userId, $data['user_id']);
    }

    public function testDetailMissingReturnsEmpty(): void
    {
        $this->assertSame([], CmsCommentLogic::detail(['id' => 99999999]));
    }

    public function testDeleteRemovesComments(): void
    {
        $articleId = $this->makeArticle();
        $userId    = $this->makeUser();
        $commentId = CmsCommentLogic::frontAdd($userId, ['article_id' => $articleId, 'content' => '待删'])['id'];

        CmsCommentLogic::delete(['id' => $commentId]);

        $this->assertNull(CmsComment::find($commentId));
    }

    public function testDeleteWithoutIdThrows(): void
    {
        $this->expectException(\app\common\exception\BusinessException::class);
        CmsCommentLogic::delete(['id' => 0]);
    }
}
