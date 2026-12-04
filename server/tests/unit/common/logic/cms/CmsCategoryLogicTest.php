<?php

declare(strict_types=1);

namespace tests\unit\common\logic\cms;

use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\exception\BusinessException;
use app\common\logic\cms\CmsArticleLogic;
use app\common\logic\cms\CmsCategoryLogic;
use app\common\model\cms\CmsCategory;
use tests\TestCase;

/**
 * 栏目逻辑测试：统计、列表、详情、树、前台与增删改
 */
class CmsCategoryLogicTest extends TestCase
{
    public function testAddNormalCategory(): void
    {
        $id = CmsCategoryLogic::add([
            'name'   => '普通栏目',
            'type'   => CmsCategoryTypeEnum::NORMAL->value,
            'status' => 1,
        ])['id'];

        $cat = CmsCategory::find($id);
        $this->assertSame(CmsCategoryTypeEnum::NORMAL->value, (string) $cat->type);
    }

    public function testAddCategoryKeepsIcon(): void
    {
        $id = CmsCategoryLogic::add([
            'name'   => '带图标栏目',
            'icon'   => '🤖',
            'type'   => CmsCategoryTypeEnum::NORMAL->value,
            'status' => 1,
        ])['id'];

        $this->assertSame('🤖', (string) CmsCategory::find($id)->icon);

        // 编辑时清空图标，库里不能残留旧值
        CmsCategoryLogic::edit(['id' => $id, 'name' => '带图标栏目', 'icon' => '', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1]);
        $this->assertSame('', (string) CmsCategory::find($id)->icon);
    }

    public function testAddSinglePageCategory(): void
    {
        $id = CmsCategoryLogic::add([
            'name'    => '关于我们',
            'type'    => CmsCategoryTypeEnum::SINGLE->value,
            'content' => '公司介绍正文',
            'status'  => 1,
        ])['id'];

        $cat = CmsCategory::find($id);
        $this->assertSame(CmsCategoryTypeEnum::SINGLE->value, (string) $cat->type);
        $this->assertSame('公司介绍正文', $cat->content);
    }

    public function testAddExternalLinkCategory(): void
    {
        $id = CmsCategoryLogic::add([
            'name'     => '外链栏目',
            'type'     => CmsCategoryTypeEnum::EXTERNAL->value,
            'link_url' => 'https://example.com',
            'status'   => 1,
        ])['id'];

        $cat = CmsCategory::find($id);
        $this->assertSame(CmsCategoryTypeEnum::EXTERNAL->value, (string) $cat->type);
        $this->assertSame('https://example.com', $cat->link_url);
    }

    public function testAddExternalLinkPrependsProtocol(): void
    {
        $id = CmsCategoryLogic::add([
            'name'     => '无协议外链',
            'type'     => CmsCategoryTypeEnum::EXTERNAL->value,
            'link_url' => 'example.com/path',
            'status'   => 1,
        ])['id'];

        $this->assertSame('https://example.com/path', CmsCategory::find($id)->link_url);
    }

    public function testAddNonSingleCategoryDropsContent(): void
    {
        $id = CmsCategoryLogic::add([
            'name'    => '普通栏目',
            'type'    => CmsCategoryTypeEnum::NORMAL->value,
            'content' => '不应入库的正文',
            'status'  => 1,
        ])['id'];

        $this->assertNull(CmsCategory::find($id)->content);
    }

    public function testDeleteCategoryWithArticleThrows(): void
    {
        $cid = CmsCategoryLogic::add(['name' => '有文章栏目', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];

        CmsArticleLogic::add(['cid' => $cid, 'title' => '文章', 'content' => 'x', 'status' => 1]);

        $this->expectException(BusinessException::class);
        CmsCategoryLogic::delete(['id' => $cid]);
    }

    public function testDeleteCategoryWithChildThrows(): void
    {
        $pid = CmsCategoryLogic::add(['name' => '父栏目', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];
        CmsCategoryLogic::add(['name' => '子栏目', 'pid' => $pid, 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1]);

        $this->expectException(BusinessException::class);
        CmsCategoryLogic::delete(['id' => $pid]);
    }

    public function testDeleteEmptyCategory(): void
    {
        $id = CmsCategoryLogic::add(['name' => '空栏目', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];

        CmsCategoryLogic::delete(['id' => $id]);
        $this->assertNull(CmsCategory::find($id));
    }

    public function testStatCountsShowAndArticles(): void
    {
        $this->addShowCategory('统计栏目');
        $this->addShowCategory('统计栏目2');

        $stat = CmsCategoryLogic::stat();

        $this->assertGreaterThanOrEqual(2, $stat['total']);
        $this->assertGreaterThanOrEqual(2, $stat['show']);
        $this->assertGreaterThanOrEqual(0, $stat['occupied']);
        $this->assertGreaterThanOrEqual(0, $stat['articles']);
    }

    public function testListsWithoutFilterReturnsTree(): void
    {
        $pid = CmsCategoryLogic::add(['name' => '父栏目', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];
        $cid = CmsCategoryLogic::add(['name' => '子栏目', 'pid' => $pid, 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];

        $result = (new CmsCategoryLogic())->lists([]);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        $names = $this->collectNames($result['lists']);
        $this->assertContains('父栏目', $names);
        $this->assertContains('子栏目', $names);
    }

    public function testListsFilteredIncludesAncestors(): void
    {
        $pid = CmsCategoryLogic::add(['name' => '父栏目', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];
        CmsCategoryLogic::add(['name' => '子栏目', 'pid' => $pid, 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1]);

        // 按子栏目名过滤，父级也要随行返回（否则树断掉）
        $result = (new CmsCategoryLogic())->lists(['name' => '子栏目']);

        // tree 模式下父是根节点，返回的是树根（1 个），子节点挂在 children
        $this->assertCount(1, $result['lists']);
        $names = $this->collectNames($result['lists']);
        $this->assertContains('父栏目', $names);
        $this->assertContains('子栏目', $names);
    }

    public function testListsFilteredNoMatchReturnsEmpty(): void
    {
        $result = (new CmsCategoryLogic())->lists(['name' => '不存在的栏目名']);

        $this->assertSame([], $result['lists']);
        $this->assertSame(0, $result['count']);
    }

    public function testDetailReturnsCategoryWithArticleCount(): void
    {
        $cid = CmsCategoryLogic::add(['name' => '详情栏目', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];
        CmsArticleLogic::add(['cid' => $cid, 'title' => '文章', 'content' => 'x', 'status' => 1]);

        $data = CmsCategoryLogic::detail(['id' => $cid]);

        $this->assertSame('详情栏目', $data['name']);
        $this->assertSame(1, $data['article_count']);
    }

    public function testEmptyImageDescStaysEmpty(): void
    {
        $id = $this->addShowCategory('无图栏目');
        $detail = CmsCategoryLogic::detail(['id' => $id]);

        $this->assertSame('', $detail['image_desc']);
    }

    public function testDetailMissingReturnsEmpty(): void
    {
        $this->assertSame([], CmsCategoryLogic::detail(['id' => 99999999]));
    }

    public function testTreeOrdersBySortDesc(): void
    {
        CmsCategoryLogic::add(['name' => '低排序', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'sort' => 1, 'status' => 1]);
        CmsCategoryLogic::add(['name' => '高排序', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'sort' => 9, 'status' => 1]);

        $tree = CmsCategoryLogic::tree();
        $names = $this->collectNames($tree);

        $this->assertContains('高排序', $names);
        $this->assertContains('低排序', $names);
        $this->assertGreaterThan(
            array_search('高排序', $names, true),
            array_search('低排序', $names, true)
        );
    }

    public function testFrontTreeExcludesHiddenAndPromotesOrphanChildren(): void
    {
        $pid = CmsCategoryLogic::add(['name' => '隐藏父', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 0])['id'];
        $cid = CmsCategoryLogic::add(['name' => '可见子', 'pid' => $pid, 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];

        $tree = CmsCategoryLogic::frontTree();
        $names = $this->collectNames($tree);

        $this->assertNotContains('隐藏父', $names);
        // 父隐藏但子可见，子被提升为根节点（pid 折成 0）
        $this->assertContains('可见子', $names);
        $child = $this->findNode($tree, '可见子');
        $this->assertSame(0, $child['pid']);
    }

    public function testFrontDetailReturnsSinglePageContent(): void
    {
        $id = CmsCategoryLogic::add([
            'name'    => '关于我们',
            'type'    => CmsCategoryTypeEnum::SINGLE->value,
            'content' => '公司介绍正文',
            'status'  => 1,
        ])['id'];

        $data = CmsCategoryLogic::frontDetail($id);

        $this->assertSame('关于我们', $data['name']);
        $this->assertSame('公司介绍正文', $data['content']);
    }

    public function testFrontDetailHiddenReturnsEmpty(): void
    {
        $id = CmsCategoryLogic::add([
            'name'   => '隐藏单页',
            'type'   => CmsCategoryTypeEnum::SINGLE->value,
            'content' => '正文',
            'status' => 0,
        ])['id'];

        $this->assertSame([], CmsCategoryLogic::frontDetail($id));
    }

    public function testFrontDetailNonSingleReturnsEmpty(): void
    {
        $id = CmsCategoryLogic::add(['name' => '普通栏目', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];

        $this->assertSame([], CmsCategoryLogic::frontDetail($id));
    }

    public function testEditUpdatesNameAndKeepsContentForSingle(): void
    {
        $id = CmsCategoryLogic::add([
            'name'    => '编辑前',
            'type'    => CmsCategoryTypeEnum::SINGLE->value,
            'content' => '旧正文',
            'status'  => 1,
        ])['id'];

        CmsCategoryLogic::edit(['id' => $id, 'name' => '编辑后', 'type' => CmsCategoryTypeEnum::SINGLE->value, 'content' => '新正文', 'status' => 1]);

        $cat = CmsCategory::find($id);
        $this->assertSame('编辑后', $cat->name);
        $this->assertSame('新正文', $cat->content);
    }

    public function testEditMissingCategoryThrows(): void
    {
        $this->expectException(BusinessException::class);
        CmsCategoryLogic::edit(['id' => 99999999, 'name' => 'x', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1]);
    }

    public function testEditSelfAsParentThrows(): void
    {
        $id = CmsCategoryLogic::add(['name' => '自身', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];

        $this->expectException(BusinessException::class);
        CmsCategoryLogic::edit(['id' => $id, 'name' => '自身', 'pid' => $id, 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1]);
    }

    public function testEditDescendantAsParentThrows(): void
    {
        $pid = CmsCategoryLogic::add(['name' => '父', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];
        $cid = CmsCategoryLogic::add(['name' => '子', 'pid' => $pid, 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];

        $this->expectException(BusinessException::class);
        // 把父栏目挂到自己子孙下面 → 环
        CmsCategoryLogic::edit(['id' => $pid, 'name' => '父', 'pid' => $cid, 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1]);
    }

    public function testUpdateSingleField(): void
    {
        $id = CmsCategoryLogic::add(['name' => '改排序', 'type' => CmsCategoryTypeEnum::NORMAL->value, 'sort' => 1, 'status' => 1])['id'];

        $result = (new CmsCategoryLogic())->update([
            'id'           => [$id],
            'update_field' => 'sort',
            'update_value' => 9,
        ]);

        $this->assertSame([$id], $result['id']);
        $this->assertTrue($result['updated']);
        $this->assertSame(9, CmsCategory::find($id)->sort);
    }

    private function addShowCategory(string $name): int
    {
        return CmsCategoryLogic::add(['name' => $name, 'type' => CmsCategoryTypeEnum::NORMAL->value, 'status' => 1])['id'];
    }

    /**
     * 递归收集树中的全部 name
     */
    private function collectNames(array $nodes): array
    {
        $names = [];
        foreach ($nodes as $node) {
            $names[] = $node['name'];
            if (!empty($node['children'])) {
                $names = array_merge($names, $this->collectNames($node['children']));
            }
        }

        return $names;
    }

    /**
     * 在树中按 name 查找节点
     */
    private function findNode(array $nodes, string $name): ?array
    {
        foreach ($nodes as $node) {
            if ($node['name'] === $name) {
                return $node;
            }
            if (!empty($node['children'])) {
                $found = $this->findNode($node['children'], $name);
                if (null !== $found) {
                    return $found;
                }
            }
        }

        return null;
    }
}
