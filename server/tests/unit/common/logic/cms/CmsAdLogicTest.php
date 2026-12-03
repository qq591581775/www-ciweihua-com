<?php

declare(strict_types=1);

namespace tests\unit\common\logic\cms;

use app\common\logic\cms\CmsAdLogic;
use app\common\logic\cms\CmsAdPositionLogic;
use app\common\model\cms\CmsAd;
use tests\TestCase;

class CmsAdLogicTest extends TestCase
{
    private function makePosition(): int
    {
        return CmsAdPositionLogic::add([
            'name'   => '首页轮播',
            'code'   => 'home_banner_' . uniqid(),
            'width'  => 1200,
            'height' => 300,
            'status' => 1,
        ])['id'];
    }

    public function testListByPositionReturnsOnlyActive(): void
    {
        $posId = $this->makePosition();
        $code  = CmsAdPositionLogic::detail($posId)['code'];

        // 有效广告
        CmsAdLogic::add([
            'position_id' => $posId,
            'title'       => '有效广告',
            'image'       => '/a.png',
            'link_url'    => 'https://example.com',
            'status'      => 1,
            'start_time'  => date('Y-m-d H:i:s', time() - 86400),
            'end_time'    => date('Y-m-d H:i:s', time() + 86400),
        ]);

        // 过期广告
        CmsAdLogic::add([
            'position_id' => $posId,
            'title'       => '过期广告',
            'image'       => '/b.png',
            'status'      => 1,
            'start_time'  => date('Y-m-d H:i:s', time() - 172800),
            'end_time'    => date('Y-m-d H:i:s', time() - 86400),
        ]);

        // 隐藏广告
        CmsAdLogic::add([
            'position_id' => $posId,
            'title'       => '隐藏广告',
            'image'       => '/c.png',
            'status'      => 0,
        ]);

        $list = CmsAdLogic::listByPosition($code);
        $titles = array_column($list, 'title');

        $this->assertContains('有效广告', $titles);
        $this->assertNotContains('过期广告', $titles);
        $this->assertNotContains('隐藏广告', $titles);
    }

    public function testListByPositionWithEmptyCode(): void
    {
        $this->assertSame([], CmsAdLogic::listByPosition('not_exist_code'));
    }

    public function testStatCountsAdRows(): void
    {
        $posId = $this->makePosition();
        CmsAdLogic::add([
            'position_id' => $posId,
            'title'       => '统计显示广告',
            'image'       => '/show.png',
            'status'      => 1,
        ]);
        CmsAdLogic::add([
            'position_id' => $posId,
            'title'       => '统计隐藏广告',
            'image'       => '/hide.png',
            'status'      => 0,
        ]);

        $stat = CmsAdLogic::stat();

        $this->assertSame(CmsAd::count(), $stat['total']);
        $this->assertSame(CmsAd::where('status', 1)->count(), $stat['show']);
    }

    public function testAddEditDelete(): void
    {
        $posId = $this->makePosition();

        $id = CmsAdLogic::add([
            'position_id' => $posId,
            'title'       => '测试广告',
            'image'       => '/t.png',
            'status'      => 1,
        ])['id'];

        $ad = CmsAd::find($id);
        $this->assertSame('测试广告', $ad->title);

        CmsAdLogic::edit(['id' => $id, 'position_id' => $posId, 'title' => '改后', 'status' => 0]);
        $this->assertSame('改后', CmsAd::find($id)->title);
        $this->assertSame(0, (int) CmsAd::find($id)->status);

        CmsAdLogic::delete(['id' => $id]);
        $this->assertTrue(CmsAd::findOrEmpty($id)->isEmpty());
    }
}
