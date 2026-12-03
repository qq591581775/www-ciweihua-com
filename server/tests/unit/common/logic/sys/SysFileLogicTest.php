<?php

declare(strict_types=1);

namespace tests\unit\common\logic\sys;

use app\common\logic\sys\SysFileLogic;
use app\common\model\sys\SysFile;
use tests\TestCase;
use think\facade\Config;

/**
 * 系统文件逻辑测试
 */
class SysFileLogicTest extends TestCase
{
    private function makeFile(array $data = []): SysFile
    {
        return SysFile::create(array_merge([
            'cid'  => 0,
            'type' => 10,
            'name' => 'demo.png',
            'uri'  => 'uploads/demo.png',
        ], $data));
    }

    public function testListsReturnsFilesWithUrl(): void
    {
        $file = $this->makeFile(['name' => '列表测试.png', 'uri' => 'uploads/list.png']);
        $this->makeFile(['name' => '其他.png', 'uri' => 'uploads/other.png']);

        $result = (new SysFileLogic())->lists(['name' => '列表测试']);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        $this->assertNotEmpty($result['lists']);
        $urls = array_column($result['lists'], 'url');
        $this->assertNotEmpty($urls[0]);
        // 列表里应包含刚创建的文件
        $ids = array_column($result['lists'], 'id');
        $this->assertContains((int) $file->id, array_map('intval', $ids));
    }

    public function testListsFilterByType(): void
    {
        $this->makeFile(['type' => 10, 'name' => '图片.png']);
        $this->makeFile(['type' => 20, 'name' => '视频.mp4']);

        $images = (new SysFileLogic())->lists(['type' => 10]);
        $videos = (new SysFileLogic())->lists(['type' => 20]);

        $this->assertGreaterThanOrEqual(1, $images['count']);
        $this->assertGreaterThanOrEqual(1, $videos['count']);
        $imageNames = array_column($images['lists'], 'name');
        $this->assertContains('图片.png', $imageNames);
        $this->assertNotContains('视频.mp4', $imageNames);
    }

    public function testMoveUpdatesCid(): void
    {
        $file = $this->makeFile(['cid' => 1]);

        SysFileLogic::move(['ids' => [$file->id], 'cid' => 9]);

        $this->assertSame(9, (int) SysFile::find($file->id)->cid);
    }

    public function testRenameUpdatesName(): void
    {
        $file = $this->makeFile(['name' => '旧名.png']);

        SysFileLogic::rename(['id' => $file->id, 'name' => '新名.png']);

        $this->assertSame('新名.png', SysFile::find($file->id)->name);
    }

    public function testDeleteRemovesRows(): void
    {
        $file = $this->makeFile(['uri' => 'uploads/to_delete.png']);

        SysFileLogic::delete(['ids' => [$file->id]]);

        $this->assertNull(SysFile::find($file->id));
    }

    public function testGetFileUrlKeepsAbsoluteHttp(): void
    {
        $this->assertSame('http://cdn.com/a.png', SysFileLogic::getFileUrl('http://cdn.com/a.png'));
        $this->assertSame('https://cdn.com/a.png', SysFileLogic::getFileUrl('https://cdn.com/a.png'));
    }

    public function testGetFileUrlCompletesLocalDomain(): void
    {
        $url = SysFileLogic::getFileUrl('uploads/demo.png');
        $this->assertStringEndsWith('uploads/demo.png', $url);
        $this->assertNotSame('uploads/demo.png', $url);
    }

    public function testGetFileUrlWithPublicPathType(): void
    {
        $url = SysFileLogic::getFileUrl('uploads/demo.png', 'public_path');
        $this->assertStringEndsWith('uploads/demo.png', $url);
    }

    public function testSetFileUrlStripsDomain(): void
    {
        $relative = SysFileLogic::setFileUrl('http://cdn.com/uploads/demo.png');
        $this->assertStringEndsWith('uploads/demo.png', $relative);
    }

    public function testSetFileUrlDeepRecursesArrays(): void
    {
        $node = [
            'url'  => 'http://cdn.com/a.png',
            'text' => '标题',
            'child' => [
                'url' => 'http://cdn.com/b.png',
            ],
        ];

        $result = SysFileLogic::setFileUrlDeep($node);

        $this->assertStringEndsWith('a.png', $result['url']);
        $this->assertSame('标题', $result['text']);
        $this->assertStringEndsWith('b.png', $result['child']['url']);
    }

    public function testSetFileUrlDeepKeepsNonString(): void
    {
        $this->assertSame(123, SysFileLogic::setFileUrlDeep(123));
    }

    public function testFormatJoinsDomainAndUri(): void
    {
        $this->assertSame('https://cdn.com/uploads/a.png', SysFileLogic::format('https://cdn.com/', '/uploads/a.png'));
        $this->assertSame('https://cdn.com/a.png', SysFileLogic::format('https://cdn.com', '/a.png'));
    }
}
