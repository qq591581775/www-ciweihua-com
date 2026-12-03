<?php

declare(strict_types=1);

namespace tests\unit\common\logic\sys;

use app\common\logic\sys\SysFileCateLogic;
use app\common\model\sys\SysFile;
use tests\TestCase;

/**
 * 文件分类逻辑测试（对应 sys_file_cate 表）
 */
class SysFileCateLogicTest extends TestCase
{
    public function testAddAndListsTree(): void
    {
        $rootId = SysFileCateLogic::add(['pid' => 0, 'type' => 10, 'name' => '图片库']);
        SysFileCateLogic::add(['pid' => $rootId, 'type' => 10, 'name' => '商品图']);

        $result = SysFileCateLogic::lists();
        $this->assertCount(1, $result['lists']);
        $root = $result['lists'][0];
        $this->assertSame((int) $rootId, (int) $root['id']);
        $this->assertSame('图片库', $root['name']);
        $this->assertCount(1, $root['children']);
        $this->assertSame('商品图', $root['children'][0]['name']);
    }

    public function testListsFilterByType(): void
    {
        SysFileCateLogic::add(['pid' => 0, 'type' => 10, 'name' => '图片']);
        SysFileCateLogic::add(['pid' => 0, 'type' => 20, 'name' => '视频']);

        $images = SysFileCateLogic::lists(['type' => 10]);
        $this->assertCount(1, $images['lists']);
        $this->assertSame('图片', $images['lists'][0]['name']);
    }

    public function testEditRenamesNode(): void
    {
        $id = SysFileCateLogic::add(['pid' => 0, 'type' => 10, 'name' => '旧名']);

        SysFileCateLogic::edit(['id' => $id, 'name' => '新名']);

        $tree = SysFileCateLogic::lists();
        $this->assertSame('新名', $tree['lists'][0]['name']);
    }

    public function testChildIdsReturnsRecursiveChildren(): void
    {
        $rootId = SysFileCateLogic::add(['pid' => 0, 'type' => 10, 'name' => '根']);
        $firstId = SysFileCateLogic::add(['pid' => $rootId, 'type' => 10, 'name' => '一级']);
        $secondId = SysFileCateLogic::add(['pid' => $firstId, 'type' => 10, 'name' => '二级']);

        $ids = SysFileCateLogic::childIds($rootId);
        $this->assertSame([(int) $firstId, (int) $secondId], array_map('intval', $ids));
    }

    public function testDeleteRemovesNodeAndCascadeFiles(): void
    {
        $rootId = SysFileCateLogic::add(['pid' => 0, 'type' => 10, 'name' => '根']);
        $childId = SysFileCateLogic::add(['pid' => $rootId, 'type' => 10, 'name' => '子']);

        $file = SysFile::create([
            'cid'  => $childId,
            'type' => 10,
            'name' => 'test.png',
            'uri'  => 'uploads/test.png',
        ]);

        SysFileCateLogic::delete(['id' => $rootId]);

        $this->assertSame([], SysFileCateLogic::lists()['lists'], '根与子节点应一并移除');
        $this->assertNull(SysFile::find($file->id));
    }
}
