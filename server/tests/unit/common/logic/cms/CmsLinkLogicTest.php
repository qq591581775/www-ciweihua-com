<?php

declare(strict_types=1);

namespace tests\unit\common\logic\cms;

use app\common\logic\cms\CmsLinkLogic;
use app\common\model\cms\CmsLink;
use tests\TestCase;

class CmsLinkLogicTest extends TestCase
{
    public function testAddAndQuery(): void
    {
        $id = CmsLinkLogic::add([
            'name'       => '测试友链',
            'url'        => 'https://example.com',
            'group_name' => '合作',
            'sort'       => 10,
            'status'     => 1,
        ])['id'];

        $link = CmsLink::find($id);
        $this->assertSame('测试友链', $link->name);
        $this->assertSame('合作', $link->group_name);
        $this->assertSame(10, (int) $link->sort);
    }

    public function testListsSortedBySort(): void
    {
        $prefix = 'lk_' . uniqid() . '_';
        CmsLinkLogic::add(['name' => $prefix . 'B', 'url' => 'https://b.com', 'sort' => 20, 'status' => 1]);
        CmsLinkLogic::add(['name' => $prefix . 'A', 'url' => 'https://a.com', 'sort' => 10, 'status' => 1]);
        CmsLinkLogic::add(['name' => $prefix . 'C', 'url' => 'https://c.com', 'sort' => 30, 'status' => 0]);

        $result = (new CmsLinkLogic())->lists([
            'name'       => $prefix,
            'status'     => 1,
            'sort_field' => 'sort',
            'sort_order' => 'asc',
        ]);
        $names = array_column($result['lists'], 'name');

        $this->assertSame([$prefix . 'A', $prefix . 'B'], $names);
        $this->assertCount(2, $result['lists']);
    }

    public function testFrontListGroupsByName(): void
    {
        CmsLinkLogic::add(['name' => 'X', 'url' => 'https://x.com', 'group_name' => 'G1', 'status' => 1]);
        CmsLinkLogic::add(['name' => 'Y', 'url' => 'https://y.com', 'group_name' => 'G2', 'status' => 1]);
        CmsLinkLogic::add(['name' => 'Z', 'url' => 'https://z.com', 'group_name' => 'G1', 'status' => 1]);

        $groups = CmsLinkLogic::frontList();
        $this->assertCount(2, $groups['G1']);
        $this->assertCount(1, $groups['G2']);
    }
}
