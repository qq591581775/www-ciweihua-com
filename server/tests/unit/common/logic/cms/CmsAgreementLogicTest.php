<?php

declare(strict_types=1);

namespace tests\unit\common\logic\cms;

use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\logic\cms\CmsAgreementConsentLogic;
use app\common\logic\cms\CmsAgreementVersionLogic;
use app\common\logic\cms\CmsCategoryLogic;
use app\common\model\cms\CmsAgreementConsent;
use app\common\model\cms\CmsAgreementVersion;
use app\common\model\cms\CmsCategory;
use app\common\model\user\User;
use tests\TestCase;

/**
 * 协议版本与同意记录测试
 */
class CmsAgreementLogicTest extends TestCase
{
    private function makeAgreement(string $content = '<p>协议正文</p>'): int
    {
        return CmsCategoryLogic::add([
            'name'    => '测试协议_' . uniqid(),
            'type'    => CmsCategoryTypeEnum::AGREEMENT->value,
            'slug'    => 'test-agreement-' . uniqid(),
            'content' => $content,
            'status'  => 1,
        ])['id'];
    }

    private function makeUser(): User
    {
        return User::create([
            'sn'       => 'A' . mt_rand(10000000, 99999999),
            'username' => 'ag_' . substr(uniqid(), -6),
            'nickname' => '协议用户' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'terminal' => 'web',
            'status'   => 1,
        ]);
    }

    public function testContentChangeCreatesNewVersionOnlyOnce(): void
    {
        $categoryId = $this->makeAgreement('<p>第一版</p>');

        $versions = CmsAgreementVersion::where('category_id', $categoryId)->order('id', 'asc')->select();
        $this->assertCount(1, $versions);
        $this->assertSame('1.0', (string) $versions[0]->version);

        CmsCategoryLogic::edit([
            'id'      => $categoryId,
            'name'    => '测试协议',
            'type'    => CmsCategoryTypeEnum::AGREEMENT->value,
            'slug'    => 'edit-agreement-' . uniqid(),
            'content' => '<p>第二版</p>',
            'status'  => 1,
        ]);

        $versions = CmsAgreementVersion::where('category_id', $categoryId)->order('id', 'asc')->select();
        $this->assertCount(2, $versions);
        $this->assertNotSame('1.0', (string) $versions[1]->version);

        // 正文没变时只改名称，不追加无意义版本
        CmsCategoryLogic::edit([
            'id'      => $categoryId,
            'name'    => '改名后的协议',
            'type'    => CmsCategoryTypeEnum::AGREEMENT->value,
            'content' => '<p>第二版</p>',
            'status'  => 1,
        ]);
        $this->assertSame(2, CmsAgreementVersion::where('category_id', $categoryId)->count());
    }

    public function testRecordConsentDeduplicatesAndStatus(): void
    {
        $categoryId = $this->makeAgreement();
        $version    = CmsAgreementVersionLogic::latestPublished($categoryId);
        $this->assertNotEmpty($version);

        $user = $this->makeUser();
        CmsAgreementConsentLogic::record((int) $user->id, $categoryId, (int) $version['id'], 'view');
        CmsAgreementConsentLogic::record((int) $user->id, $categoryId, (int) $version['id'], 'view');

        $this->assertSame(
            1,
            CmsAgreementConsent::where('user_id', (int) $user->id)
                ->where('category_id', $categoryId)
                ->where('scene', 'view')
                ->count()
        );

        $status = CmsAgreementConsentLogic::status((int) $user->id, $categoryId);
        $this->assertTrue($status['agreed']);
        $this->assertSame('1.0', $status['version']);
    }

    public function testStatCountsPublishedAndConsent(): void
    {
        $categoryId = $this->makeAgreement();
        $user       = $this->makeUser();
        $version    = CmsAgreementVersionLogic::latestPublished($categoryId);
        CmsAgreementConsentLogic::record((int) $user->id, $categoryId, (int) $version['id']);

        $stat = CmsAgreementVersionLogic::stat($categoryId);
        $this->assertSame(1, $stat['total']);
        $this->assertSame(1, $stat['published']);
        $this->assertGreaterThanOrEqual(1, $stat['agreed']);
    }

    public function testFrontAgreementReturnsVersionAndSanitizedContent(): void
    {
        $slug = 'front-agreement-' . uniqid();
        CmsCategory::create([
            'name'    => '前台协议',
            'type'    => CmsCategoryTypeEnum::AGREEMENT->value,
            'slug'    => $slug,
            'content' => '<p>正文</p><script>alert(1)</script>',
            'status'  => 1,
        ]);

        $row = CmsCategoryLogic::frontAgreement($slug);

        $this->assertNotEmpty($row);
        $this->assertArrayHasKey('version', $row);
        $this->assertStringNotContainsString('<script', $row['content']);
    }
}
