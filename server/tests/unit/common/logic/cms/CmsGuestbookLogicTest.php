<?php

declare(strict_types=1);

namespace tests\unit\common\logic\cms;

use app\common\logic\cms\CmsGuestbookLogic;
use app\common\model\cms\CmsGuestbook;
use tests\TestCase;

class CmsGuestbookLogicTest extends TestCase
{
    public function testAddSetsPendingStatus(): void
    {
        $id = CmsGuestbookLogic::add([
            'name'    => '访客',
            'contact' => 'test@example.com',
            'content' => '这是一条留言',
        ])['id'];

        $gb = CmsGuestbook::find($id);
        $this->assertSame(0, (int) $gb->status);
        $this->assertSame('访客', $gb->name);
        $this->assertSame('这是一条留言', $gb->content);
    }

    public function testReplySetsRepliedStatus(): void
    {
        $id = CmsGuestbookLogic::add([
            'name'    => '访客',
            'content' => '留言内容',
        ])['id'];

        CmsGuestbookLogic::reply(['id' => $id, 'reply' => '感谢留言']);

        $gb = CmsGuestbook::find($id);
        $this->assertSame(1, (int) $gb->status);
        $this->assertSame('感谢留言', $gb->reply);
        $this->assertNotNull($gb->reply_time);
    }

    public function testFrontListsHidesContact(): void
    {
        $id = CmsGuestbookLogic::add([
            'name'    => '前台访客',
            'contact' => '13800000000',
            'content' => '前台留言墙内容',
        ])['id'];

        $result = (new CmsGuestbookLogic())->frontLists(['page_size' => 20]);

        $row = null;
        foreach ($result['lists'] as $item) {
            if ((int) $item['id'] === $id) {
                $row = $item;
                break;
            }
        }

        $this->assertNotNull($row);
        $this->assertArrayNotHasKey('contact', $row);
        $this->assertSame('前台访客', $row['name']);
        $this->assertSame('前台留言墙内容', $row['content']);
    }
}
