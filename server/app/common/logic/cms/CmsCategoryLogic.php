<?php

declare(strict_types=1);

namespace app\common\logic\cms;

use app\BaseLogic;
use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\enum\cms\CmsStatusEnum;
use app\common\exception\BusinessException;
use app\common\model\cms\CmsArticle;
use app\common\model\cms\CmsCategory;
use app\common\model\cms\CmsContent;
use app\common\logic\sys\SysFileLogic;
use app\common\service\security\HtmlSanitizerService;
use app\common\service\cms\CmsFrontPathService;
use app\common\service\cms\SeoSnapshotService;

/**
 * 内容栏目逻辑（后台：栏目树维护）
 */
class CmsCategoryLogic extends BaseLogic
{
    // 虚拟字段：列表与详情一起下发，前端不必自己拿枚举表翻译类型与状态
    protected const APPEND_FIELDS = ['type_desc', 'type_color', 'status_desc', 'status_color', 'image_desc'];

    // 树形排序：同级按 sort 倒序，同值按 id 正序，保证刷新前后顺序不跳
    protected const TREE_ORDER = ['sort' => 'desc', 'id' => 'asc'];

    // 列表不带单页正文：content 是 mediumtext，一棵栏目树全量塞进响应，光是传就比查还慢
    protected const LISTS_FIELDS = [
        'id', 'pid', 'name', 'icon', 'type', 'image', 'description', 'link_url', 'slug',
        'seo_title', 'seo_keywords', 'seo_description',
        'sort', 'status', 'is_nav', 'page_limit', 'remark', 'create_time', 'update_time',
    ];

    /**
     * 栏目汇总（不受列表筛选影响）
     *
     * 只出后台那四张卡片要用的数：再多加一栏就得在页面上多摆一栏，
     * 「隐藏数」这类 total-show 的减法让管理员自己心算比给个空转字段好。
     *
     * @return array
     */
    public static function stat(): array
    {
        return [
            'total'    => CmsCategory::count(),
            'show'     => CmsCategory::where('status', CmsStatusEnum::SHOW->value)->count(),
            // 挂了文章的栏目数：删栏目要先移文，这个数直接告诉管理员几个栏目动得动
            'occupied' => count(array_unique(CmsArticle::column('cid'))),
            'articles' => CmsArticle::count(),
        ];
    }

    /**
     * 栏目列表（树形，不分页）
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params = []): array
    {
        $where = $this->buildWhere($params, [
            'id'          => 'int',
            'pid'         => 'int',
            'name'        => 'like',
            'type'        => 'str',
            'status'      => 'int',
            'remark'      => 'like',
            'sort'        => 'between',
            'create_time' => 'time',
            'update_time' => 'time',
        ]);

        // 无筛选：整表转树
        if (empty($where)) {
            $lists = linear_to_tree(
                CmsCategory::field(self::LISTS_FIELDS)
                    ->order(self::TREE_ORDER)
                    ->append(self::APPEND_FIELDS)
                    ->select()
                    ->toArray(),
                'children'
            );
            self::withFrontPath($lists);

            return [
                'lists' => $lists,
                'count' => CmsCategory::count(),
            ];
        }

        $hitIds = CmsCategory::where($where)->column('id');
        if (empty($hitIds)) {
            return ['lists' => [], 'count' => 0];
        }

        // 命中的子项要连同上级一起返回，否则父级被筛掉时 linear_to_tree 会把整条子树丢掉；
        // 最上层的保留行改成 pid=0 当根节点，只动这次响应的数据，不回写库
        $keepIds = $this->withAncestors($hitIds);
        $lists   = CmsCategory::where('id', 'in', $keepIds)
            ->field(self::LISTS_FIELDS)
            ->order(self::TREE_ORDER)
            ->append(self::APPEND_FIELDS)
            ->select()
            ->toArray()
        ;
        foreach ($lists as &$row) {
            if (!in_array((int) $row['pid'], $keepIds, true)) {
                $row['pid'] = 0;
            }
        }
        unset($row);

        self::withFrontPath($lists);

        return [
            'lists' => linear_to_tree($lists, 'children'),
            'count' => count($hitIds),
        ];
    }

    /**
     * 给栏目（含子栏目）补前台地址
     *
     * @param array $nodes
     * @return void
     */
    private static function withFrontPath(array &$nodes): void
    {
        foreach ($nodes as &$node) {
            $node['front_path'] = CmsFrontPathService::category($node);
            if (!empty($node['children'])) {
                self::withFrontPath($node['children']);
            }
        }
        unset($node);
    }

    /**
     * 栏目详情
     *
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        $category = CmsCategory::findOrEmpty((int) $params['id']);
        if ($category->isEmpty()) {
            return [];
        }

        $data            = $category->append(self::APPEND_FIELDS)->toArray();
        $data['content'] = CmsContent::contentOf((int) ($data['content_id'] ?? 0));
        // 删栏目要先移文，详情页把挂了多少篇摆出来，管理员点删除前就知道会不会被拦
        $data['article_count'] = CmsArticle::where('cid', (int) $category->id)->count();

        return $data;
    }

    /**
     * 栏目树（父级选择与文章表单的栏目下拉用）
     *
     * 隐藏栏目也要返回：文章可能正挂在一个后来隐藏的栏目上，下拉里没有这一项
     * 就显示成空白，管理员看不出这篇属于哪栏。前端把 status=0 的节点置灰，选不了但看得见。
     *
     * @return array
     */
    public static function tree(): array
    {
        return linear_to_tree(
            CmsCategory::order(self::TREE_ORDER)->field(['id', 'pid', 'name', 'type', 'status'])->append(['type_desc', 'status_desc'])->select()->toArray(),
            'children'
        );
    }

    /**
     * 前台栏目树（导航用：只返回显示中的栏目）
     *
     * 父栏目隐藏、子栏目仍在显示时，把这一行的 pid 折成 0 当根节点，只动这次响应的数据——
     * 否则 linear_to_tree 找不到上级会把整棵子树丢掉，导航上凭空少一块。
     *
     * @return array
     */
    public static function frontTree(): array
    {
        // 协议是独立页面，不进前台导航树；单页仍按原逻辑作为导航节点展示
        $rows = CmsCategory::where('status', CmsStatusEnum::SHOW->value)
            ->where('type', '<>', CmsCategoryTypeEnum::AGREEMENT->value)
            ->field(['id', 'pid', 'name', 'type', 'link_url', 'description', 'image'])
            ->append(['type_desc', 'image_desc'])
            ->order(self::TREE_ORDER)
            ->select()
            ->toArray();

        $visible = array_map('intval', array_column($rows, 'id'));
        foreach ($rows as &$row) {
            if (!in_array((int) $row['pid'], $visible, true)) {
                $row['pid'] = 0;
            }
        }
        unset($row);

        return linear_to_tree($rows, 'children');
    }

    /**
     * 前台单页栏目详情（只有「显示中 + 单页」两个条件同时成立才给正文）
     *
     * @param int $id
     * @return array
     */
    public static function frontDetail(int $id): array
    {
        $category = CmsCategory::where('id', $id)
            ->where('status', CmsStatusEnum::SHOW->value)
            ->where('type', CmsCategoryTypeEnum::SINGLE->value)
            ->field([
                'id',
                'pid',
                'name',
                'type',
                'content_id',
                'description',
                'image',
                'seo_title',
                'seo_keywords',
                'seo_description',
            ])
            ->append(['type_desc', 'image_desc'])
            ->findOrEmpty();

        if ($category->isEmpty()) {
            return [];
        }

        $row            = $category->toArray();
        $row['content'] = HtmlSanitizerService::clean(
            CmsContent::contentOf((int) ($row['content_id'] ?? 0))
        );

        return $row;
    }

    /**
     * 协议栏目（按别名取，前台无站点头尾的独立页，优先返回当前生效版本）
     *
     * @param string $slug
     * @return array
     */
    public static function frontAgreement(string $slug): array
    {
        $slug = strtolower(trim($slug));
        if ('' === $slug) {
            return [];
        }

        $category = CmsCategory::where('slug', $slug)
            ->where('status', CmsStatusEnum::SHOW->value)
            ->where('type', CmsCategoryTypeEnum::AGREEMENT->value)
            ->field([
                'id',
                'name',
                'slug',
                'content_id',
                'description',
                'seo_title',
                'seo_keywords',
                'seo_description',
                'update_time',
            ])
            ->findOrEmpty();

        if ($category->isEmpty()) {
            return [];
        }

        $row            = $category->toArray();
        $row['content'] = HtmlSanitizerService::clean(
            CmsContent::contentOf((int) ($row['content_id'] ?? 0))
        );

        if (!empty($version)) {
            $row['version_id']     = (int) $version['id'];
            $row['version']        = (string) $version['version'];
            $row['effective_time'] = (string) $version['effective_time'];
            $row['content']        = HtmlSanitizerService::clean((string) $version['content']);
            if (empty($row['description']) && !empty($version['summary'])) {
                $row['description'] = (string) $version['summary'];
            }
        }

        return $row;
    }

    /**
     * 新增栏目
     *
     * @param array $params
     * @return array
     */
    public static function add(array $params): array
    {
        $category  = CmsCategory::create(self::writeData($params));
        $contentId = self::saveContentOf($params, $category);
        if ($contentId > 0) {
            $category->save(['content_id' => $contentId]);
        }
        SeoSnapshotService::syncCategory((int) $category->id);

        return ['id' => (int) $category->id];
    }

    /**
     * 编辑栏目
     *
     * @param array $params
     * @return bool
     */
    public static function edit(array $params): bool
    {
        $category = CmsCategory::findOrEmpty((int) $params['id']);
        if ($category->isEmpty()) {
            throw new BusinessException('栏目不存在');
        }

        $data = self::writeData($params);
        // 上级不能是自己或自己的后代，否则树里出现环，前台导航会递归爆掉
        self::assertNotDescendant((int) $params['id'], (int) $data['pid']);

        $category->save($data);

        if (array_key_exists('content', $params)) {
            $contentId = self::saveContentOf($params, $category);
            if ($contentId !== (int) ($category->content_id ?? 0)) {
                $category->save(['content_id' => $contentId]);
            }
        }

        SeoSnapshotService::syncCategory((int) $category->id);

        return true;
    }

    /**
     * 删除栏目（物理删除）
     *
     * 栏目是文章身上的外键，删掉还有文章的栏目会让列表出现空归属，
     * 子栏目同理——所以两道护栏都先拦下来，让管理员自己移走。
     *
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) $params['id'])));

        $usedByArticle = CmsArticle::whereIn('cid', $ids)->distinct(true)->column('cid');
        if (!empty($usedByArticle)) {
            throw new BusinessException('栏目「' . self::names($usedByArticle) . '」下仍有文章，请先移走再删除');
        }

        $usedByChild = CmsCategory::whereIn('pid', $ids)->distinct(true)->column('pid');
        if (!empty($usedByChild)) {
            throw new BusinessException('栏目「' . self::names($usedByChild) . '」下仍有子栏目，请先删除子栏目');
        }

        $contentIds = CmsCategory::whereIn('id', $ids)->column('content_id');
        CmsCategory::destroy($ids);
        CmsContent::removeByIds($contentIds);

        foreach ($ids as $id) {
            SeoSnapshotService::syncCategory((int) $id);
        }

        return true;
    }

    /**
     * 单字段更新（名称、排序、状态、备注）
     *
     * @param array $params
     * @return array
     */
    public function update(array $params): array
    {
        $ids = (array) $params['id'];

        CmsCategory::whereIn('id', $ids)->update([
            $params['update_field'] => $params['update_value'],
        ]);

        foreach ($ids as $id) {
            SeoSnapshotService::syncCategory((int) $id);
        }

        return ['id' => $ids, 'updated' => true];
    }

    /**
     * 入库前的字段归一：类型必须命中英文枚举，状态强制整型，单页正文只有单页栏目才留
     *
     * @param array $params
     * @return array
     */
    protected static function writeData(array $params): array
    {
        $typeEnum = CmsCategoryTypeEnum::fromValue($params['type'] ?? '');
        if (null === $typeEnum) {
            throw new BusinessException('栏目类型值错误');
        }
        $type = $typeEnum->value;

        $slug = trim((string) ($params['slug'] ?? ''));
        $data = [
            'pid'             => (int) ($params['pid'] ?? 0),
            'name'            => trim((string) $params['name']),
            'icon'            => trim((string) ($params['icon'] ?? '')),
            'type'            => $type,
            'image'           => SysFileLogic::setFileUrl(trim((string) ($params['image'] ?? ''))),
            'description'     => trim((string) ($params['description'] ?? '')),
            'link_url'        => trim((string) ($params['link_url'] ?? '')),
            'slug'            => CmsCategoryTypeEnum::AGREEMENT->value === $type
                ? strtolower($slug)
                : ('' !== $slug ? $slug : null),
            'seo_title'       => trim((string) ($params['seo_title'] ?? '')),
            'seo_keywords'    => trim((string) ($params['seo_keywords'] ?? '')),
            'seo_description' => trim((string) ($params['seo_description'] ?? '')),
            'sort'            => (int) ($params['sort'] ?? 0),
            'status'          => (int) $params['status'],
            // 是否进前台头部菜单：默认进，关掉只影响导航，不影响栏目页本身
            'is_nav'          => (int) ($params['is_nav'] ?? 1),
            'remark'          => trim((string) ($params['remark'] ?? '')),
        ];

        // 链接栏目的地址补协议，前台直接 window.open 才不会被当相对路径
        if (
            CmsCategoryTypeEnum::LINK->value === $type
            && '' !== $data['link_url']
            && !preg_match('#^(https?://|mailto:|/)#i', $data['link_url'])
        ) {
            $data['link_url'] = 'https://' . $data['link_url'];
        }

        return $data;
    }

    /**
     * 命中行 + 它们的全部上级 id
     *
     * @param array $ids
     * @return array
     */
    private function withAncestors(array $ids): array
    {
        $pidMap = CmsCategory::column('pid', 'id');
        $keep   = [];
        foreach ($ids as $id) {
            $current = (int) $id;
            // 只在上级真实存在时往上补；已补过的说明祖先链走过了，同时防住脏数据里的 pid 环死循环
            while ($current > 0 && isset($pidMap[$current]) && !isset($keep[$current])) {
                $keep[$current] = true;
                $current        = (int) $pidMap[$current];
            }
        }

        return array_keys($keep);
    }

    /**
     * 校验上级不是自己的后代
     *
     * @param int $id  当前栏目
     * @param int $pid 目标上级
     * @return void
     */
    private static function assertNotDescendant(int $id, int $pid): void
    {
        $pidMap = CmsCategory::column('pid', 'id');

        $current = $pid;
        while ($current > 0) {
            if ($current === $id) {
                throw new BusinessException('上级栏目不能是自己的子栏目');
            }
            $current = (int) ($pidMap[$current] ?? 0);
        }

        if ($pid === $id) {
            throw new BusinessException('上级栏目不能是自己');
        }
    }

    /**
     * 按 id 取栏目名称，拼成一句话里能读的名单
     *
     * @param array $ids
     * @return string
     */
    private static function names(array $ids): string
    {
        $names = CmsCategory::whereIn('id', $ids)->column('name');

        return implode('、', array_filter($names));
    }

    /**
     * 单页/协议栏目保存正文，返回内容ID；其它类型不写正文
     *
     * @param array $params
     * @param \app\common\model\cms\CmsCategory $category
     * @return int
     */
    private static function saveContentOf(array $params, $category): int
    {
        $type = (string) ($params['type'] ?? $category->type ?? '');
        if (!in_array($type, [
            CmsCategoryTypeEnum::SINGLE->value,
            CmsCategoryTypeEnum::AGREEMENT->value,
        ], true)) {
            return (int) ($category->content_id ?? 0);
        }

        if (!array_key_exists('content', $params)) {
            return (int) ($category->content_id ?? 0);
        }

        return CmsContent::saveContent(
            HtmlSanitizerService::clean((string) $params['content']),
            (int) ($category->content_id ?? 0)
        );
    }
}
