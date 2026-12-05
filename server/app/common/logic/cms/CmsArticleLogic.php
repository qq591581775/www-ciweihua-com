<?php

declare(strict_types=1);

namespace app\common\logic\cms;

use app\BaseLogic;
use app\common\enum\cms\CmsArticleStatusEnum;
use app\common\enum\cms\CmsAuditStatusEnum;
use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\enum\cms\CmsStatusEnum;
use app\common\enum\YesNoEnum;
use app\common\exception\BusinessException;
use app\common\model\cms\CmsArticle;
use app\common\model\cms\CmsContent;
use app\common\model\cms\CmsTagMap;
use app\common\model\cms\CmsCategory;
use app\common\model\cms\CmsComment;
use app\common\logic\sys\SysFileLogic;
use app\common\service\security\HtmlSanitizerService;
use app\common\service\cms\CmsFrontPathService;
use app\common\service\cms\SeoSnapshotService;

/**
 * 内容文章逻辑（后台：文章维护）
 */
class CmsArticleLogic extends BaseLogic
{
    // 栏目只带出名称与类型：整行栏目会把单页正文与 SEO 三栏一起塞进列表响应
    protected const CATEGORY_FIELDS = ['id', 'name', 'type'];

    protected const APPEND_FIELDS = ['status_desc', 'status_color', 'image_desc'];

    // 前台只要图片的完整地址：状态是后台内部管理字段，通过枚举 translate 出来给前台反而是噪声
    protected const FRONT_APPEND_FIELDS = ['image_desc'];

    // 前台排序固定：置顶优先，其次新稿在前，同值按 id 兜底，不给调用方传排序列的余地
    protected const FRONT_ORDER = ['is_top' => 'desc', 'publish_time' => 'desc', 'id' => 'desc'];

    /**
     * 文章汇总（不受列表筛选影响）
     *
     * 只出后台那四张卡片要用的数：「隐藏数」是 total-show 的减法，
     * 「已发文的栏目数」与栏目页的 occupied 是同一个数，摆两处反而要人核对。
     *
     * @return array
     */
    public static function stat(): array
    {
        // 先结算到期稿：后台统计与列表都以「当前是否真的已发布」为准
        self::publishDue();

        $published = CmsArticle::where('status', CmsArticleStatusEnum::PUBLISHED->value)->count();

        return [
            'total'     => CmsArticle::count(),
            'published' => $published,
            'show'      => $published,
            'draft'     => CmsArticle::where('status', CmsArticleStatusEnum::DRAFT->value)->count(),
            'scheduled' => CmsArticle::where('status', CmsArticleStatusEnum::SCHEDULED->value)->count(),
            'top'       => CmsArticle::where('is_top', YesNoEnum::YES->value)->count(),
            'recommend' => CmsArticle::where('is_recommend', YesNoEnum::YES->value)->count(),
        ];
    }

    /**
     * 文章列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params = []): array
    {
        self::publishDue();

        $where = $this->buildWhere($params, [
            'id'           => 'int',
            'title'        => 'like',
            'author'       => 'like',
            'status'       => 'int',
            'is_top'       => 'int',
            'is_recommend' => 'int',
            'sort'         => 'between',
            'publish_time' => 'time',
            'create_time'  => 'time',
            'update_time'  => 'time',
        ]);

        // 栏目筛选含子栏目：管理员点「公司新闻」期望看到它下面所有小栏目的文章，
        // 只按 cid 精确匹配的话，父栏目永远筛不出东西。
        // 因此 cid 不进上面的 buildWhere——那里只会拼出等值条件，和这条 IN 同时生效就变成「既是父又是子」，永远筛空。
        if (!empty($params['cid'])) {
            $where[] = ['cid', 'in', $this->categoryWithChildren((int) $params['cid'])];
        }

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $query = CmsArticle::where($where);

        $count = (clone $query)->count();
        $lists = $query
            ->with(['category' => fn ($q) => $q->field(self::CATEGORY_FIELDS)])
            ->field('id,cid,title,slug,description,image,author,link_url,is_top,is_recommend,is_comment,publish_time,click_virtual,click_actual,sort,status,create_time,update_time')
            ->append(self::APPEND_FIELDS)
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->select()
            ->toArray()
        ;

        $commentCounts = $this->commentCounts(array_column($lists, 'id'));

        foreach ($lists as &$item) {
            $item['category_name'] = $item['category']['name'] ?? '';
            // 浏览量 = 虚拟 + 实际：两列各自有写入方（管理员填虚拟、前台开一篇加一实际），
            // 前台展示与后台列表都只看合计，分开展示会让人以为数据对不上
            $item['click_count']   = (int) $item['click_virtual'] + (int) $item['click_actual'];
            $item['comment_count'] = (int) ($commentCounts[$item['id']] ?? 0);
            // 前台访问地址：模板没配就是空串，前端据此决定标题是否渲染成链接
            $item['front_path']    = CmsFrontPathService::article($item);
        }
        unset($item);

        return [
            'lists' => $lists,
            'count' => $count,
        ];
    }

    /**
     * 文章详情（含正文）
     *
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        $article = CmsArticle::with(['category' => fn ($q) => $q->field(self::CATEGORY_FIELDS)])
            ->where('id', (int) $params['id'])
            ->append(self::APPEND_FIELDS)
            ->findOrEmpty();

        if ($article->isEmpty()) {
            return [];
        }

        $data                  = $article->toArray();
        $data['content']       = CmsContent::contentOf((int) ($data['content_id'] ?? 0));
        $data['category_name'] = $data['category']['name'] ?? '';
        $data['click_count']   = (int) $data['click_virtual'] + (int) $data['click_actual'];
        // 与列表同口径：只数已通过审核的评论，否则详情页比列表多几条，看着像数据对不上
        $data['comment_count'] = CmsComment::where('article_id', (int) $data['id'])
            ->where('audit_status', CmsAuditStatusEnum::PASSED->value)
            ->count();
        $data['tags'] = CmsTagLogic::tagsByArticle((int) $data['id']);
        $data['tag_ids'] = array_column($data['tags'], 'id');

        return $data;
    }

    /**
     * 前台文章列表（只给显示中的文章，排序固定：置顶 → 发布时间 → id）
     *
     * 与后台 lists 的差异都围绕「前台看不到不该看的」：
     * 隐藏栏目及其下级不进结果、不接受调用方指定排序列、不下发正文与审核无关的内部列。
     *
     * @param array $params
     * @return array
     */
    public function frontLists(array $params = []): array
    {
        // 没有常驻计划任务时，前台每次读取顺带结算到期稿，避免定时文章到了时间还压在库里
        self::publishDue();

        [$pageNo, $pageSize] = $this->buildFrontParams($params);

        $where = [
            ['status', '=', CmsArticleStatusEnum::PUBLISHED->value],
            ['publish_time', '<=', date('Y-m-d H:i:s')],
        ];

        $cid = (int) ($params['cid'] ?? 0);
        if ($cid > 0) {
            // 选父栏目连可见的下级一起出；栏目本身被隐藏时这一栏就是空结果
            $cids = self::visibleSubtreeIds($cid);
        } else {
            // 不带栏目是全站汇总，同样要按栏目可见性收窄，否则不传 cid 反而能翻到隐藏栏目里的稿件
            $cids = self::visibleCategoryIds();
        }

        // 内容类型：产品 / 服务 / 活动 / 案例各自成频道，列表只出同类型栏目的文章
        // 只接受英文枚举值；旧数字参数不再兼容，传入无法识别的 type 按空结果处理。
        $rawType = trim((string) ($params['type'] ?? ''));
        $channel = CmsCategoryTypeEnum::fromValue($rawType);
        if ('' !== $rawType && null === $channel) {
            // 传了 type 但不是已登记取值：按空结果处理，不能退化成「不筛选」翻出全站文章
            return ['lists' => [], 'count' => 0, 'page_no' => $pageNo, 'page_size' => $pageSize];
        }
        if (null !== $channel) {
            if (!$channel->isArticleChannel()) {
                return ['lists' => [], 'count' => 0, 'page_no' => $pageNo, 'page_size' => $pageSize];
            }
            $cids = array_values(array_intersect(
                $cids,
                array_map('intval', CmsCategory::where('type', $channel->value)->column('id'))
            ));
        }

        if (empty($cids)) {
            return ['lists' => [], 'count' => 0, 'page_no' => $pageNo, 'page_size' => $pageSize];
        }
        $where[] = ['cid', 'in', $cids];

        $keyword = trim((string) ($params['keyword'] ?? ''));
        if ('' !== $keyword) {
            $where[] = ['title', 'like', '%' . $keyword . '%'];
        }

        // 标签筛选：先把命中标签的文章 id 取出来，再与栏目/关键词条件取交集
        $tagId = (int) ($params['tag_id'] ?? 0);
        if ($tagId > 0) {
            $articleIds = CmsTagMap::where('tag_id', $tagId)->column('article_id');
            if (empty($articleIds)) {
                return ['lists' => [], 'count' => 0, 'page_no' => $pageNo, 'page_size' => $pageSize];
            }
            $where[] = ['id', 'in', array_map('intval', $articleIds)];
        }

        // 首页推荐位只取推荐稿；其余调用方不传即不限制
        if (!empty($params['is_recommend'])) {
            $where[] = ['is_recommend', '=', YesNoEnum::YES->value];
        }

        $query = CmsArticle::where($where);

        $count = (clone $query)->count();
        $lists = $query
            ->with(['category' => fn ($q) => $q->field(self::CATEGORY_FIELDS)])
            ->field('id,cid,title,slug,description,image,author,link_url,is_top,is_recommend,is_comment,publish_time,click_virtual,click_actual')
            ->append(self::FRONT_APPEND_FIELDS)
            ->order(self::FRONT_ORDER)
            ->page($pageNo, $pageSize)
            ->select()
            ->toArray();

        $commentCounts = $this->commentCounts(array_column($lists, 'id'));
        $tagMap        = $this->articleTags(array_column($lists, 'id'));

        foreach ($lists as &$item) {
            $item                  = self::toFrontRow($item);
            $item['comment_count'] = (int) ($commentCounts[$item['id']] ?? 0);
            $item['tags']          = $tagMap[$item['id']] ?? [];
        }
        unset($item);

        return [
            'lists'     => $lists,
            'count'     => $count,
            'page_no'   => $pageNo,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 前台文章详情（含正文，打开一次实际浏览量 +1）
     *
     * @param int    $id
     * @param string $terminal web / wap：正文自动内联按终端生成不同的标签列表链接
     * @param bool   $countClick
     * @param string $slug 频道详情使用访问别名；为空时按 id 查询
     * @return array
     */
    public function frontDetail(int $id, string $terminal = 'web', bool $countClick = true, string $slug = ''): array
    {
        self::publishDue();

        $query = CmsArticle::with(['category' => fn ($q) => $q->field(['id', 'name', 'type', 'pid', 'status'])])
            ->where('status', CmsArticleStatusEnum::PUBLISHED->value);
        $query = '' !== trim($slug) ? $query->where('slug', trim($slug)) : $query->where('id', $id);
        $article = $query
            ->where('publish_time', '<=', date('Y-m-d H:i:s'))
            ->append(self::FRONT_APPEND_FIELDS)
            ->findOrEmpty();

        // 栏目隐藏或已删除时同样按「不存在」处理：列表里翻不到但 id 是连续的，不拦这一条等于留了个直链入口
        $category = $article->isEmpty() ? null : $article->category;
        if (null === $category || CmsStatusEnum::SHOW->value !== (int) $category->status) {
            return [];
        }

        if ($article->isEmpty()) {
            return [];
        }

        $articleId = (int) $article->id;

        // 实际浏览量只在开详情时累加，编辑表单不收这一列；inc 走 SQL 自增，避免并发下读到同一个数各自加一
        if ($countClick) {
            CmsArticle::where('id', $articleId)->inc('click_actual')->update();
        }

        $data                  = self::toFrontRow($article->toArray());
        // 正文只在 cms_content：列表查询不带，详情才补一次
        $data['content']       = CmsContent::contentOf((int) ($article->content_id ?? 0));
        // 与列表同口径：只数已通过审核的评论，否则详情页比列表多几条，看着像数据对不上
        $data['comment_count'] = CmsComment::where('article_id', $articleId)
            ->where('audit_status', CmsAuditStatusEnum::PASSED->value)
            ->count();
        $data['tags'] = CmsTagLogic::frontTagsByArticle($articleId);
        // 历史稿件可能在清洗规则上线前入库，前台输出再兜一次底，避免旧数据绕过白名单
        $data['content'] = CmsTagLogic::inlineArticleContent(
            HtmlSanitizerService::clean((string) ($data['content'] ?? '')),
            $data['tags'],
            'wap' === $terminal ? 'wap' : 'web'
        );
        // 相关阅读：同栏目优先，不足时用同标签文章补齐，全部只取前台可见稿
        $data['related'] = $this->relatedArticles(
            $articleId,
            (int) $article->cid,
            array_column($data['tags'], 'id')
        );

        return $data;
    }

    /**
     * 相关阅读（同栏目优先，同标签补齐）
     *
     * @param int   $articleId 当前文章 ID
     * @param int   $cid       当前文章栏目 ID
     * @param array $tagIds    当前文章标签 ID
     * @param int   $limit     最多返回条数
     * @return array
     */
    protected function relatedArticles(int $articleId, int $cid, array $tagIds, int $limit = 5): array
    {
        $visibleCids = self::visibleCategoryIds();
        if (empty($visibleCids)) {
            return [];
        }

        $baseWhere = [
            ['id', '<>', $articleId],
            ['status', '=', CmsArticleStatusEnum::PUBLISHED->value],
            ['publish_time', '<=', date('Y-m-d H:i:s')],
            ['cid', 'in', $visibleCids],
        ];

        $rows = CmsArticle::where($baseWhere)
            ->where('cid', $cid)
            ->with(['category' => fn ($q) => $q->field(self::CATEGORY_FIELDS)])
            ->field('id,cid,title,slug,description,image,author,publish_time,click_virtual,click_actual')
            ->append(self::FRONT_APPEND_FIELDS)
            ->order(self::FRONT_ORDER)
            ->limit($limit)
            ->select()
            ->toArray();

        $remain = $limit - count($rows);
        if ($remain > 0 && !empty($tagIds)) {
            $tagArticleIds = CmsTagMap::whereIn('tag_id', array_map('intval', $tagIds))
                ->where('article_id', '<>', $articleId)
                ->column('article_id');
            if (!empty($tagArticleIds)) {
                $tagRows = CmsArticle::where($baseWhere)
                    ->whereIn('id', array_map('intval', $tagArticleIds))
                    ->whereNotIn('id', array_merge([$articleId], array_column($rows, 'id')))
                    ->with(['category' => fn ($q) => $q->field(self::CATEGORY_FIELDS)])
                    ->field('id,cid,title,slug,description,image,author,publish_time,click_virtual,click_actual')
                    ->append(self::FRONT_APPEND_FIELDS)
                    ->order(self::FRONT_ORDER)
                    ->limit($remain)
                    ->select()
                    ->toArray();
                $rows = array_merge($rows, $tagRows);
            }
        }

        return array_map(fn (array $row) => self::toFrontRow($row), $rows);
    }

    /**
     * 新增文章
     *
     * @param array $params
     * @return array
     */
    public static function add(array $params): array
    {
        $data = self::writeData($params);
        self::assertSlugUnique($data['slug'] ?? null);

        $article = CmsArticle::create($data);
        // 正文写独立内容表，文章只记内容ID
        $contentId = CmsContent::saveContent(
            HtmlSanitizerService::clean((string) ($params['content'] ?? ''))
        );
        $article->save(['content_id' => $contentId]);

        $tagIds = isset($params['tag_ids']) ? (array) $params['tag_ids'] : [];
        CmsTagLogic::syncArticleTags((int) $article->id, $tagIds);
        SeoSnapshotService::syncArticle((int) $article->id);

        return ['id' => (int) $article->id];
    }

    /**
     * 编辑文章
     *
     * @param array $params
     * @return bool
     */
    public static function edit(array $params): bool
    {
        $article = CmsArticle::findOrEmpty((int) $params['id']);
        if ($article->isEmpty()) {
            throw new BusinessException('文章不存在');
        }

        $oldSlug = (string) ($article->slug ?? '');
        $data = self::writeData($params);
        self::assertSlugUnique($data['slug'] ?? null, (int) $params['id']);

        $article->save($data);
        // 正文单独成表：只有请求里带了 content 才写，避免改状态时把正文覆盖成空
        if (array_key_exists('content', $params)) {
            $oldContentId = (int) ($article->content_id ?? 0);
            $contentId    = CmsContent::saveContent(
                HtmlSanitizerService::clean((string) $params['content']),
                $oldContentId
            );
            if ($contentId !== $oldContentId) {
                $article->save(['content_id' => $contentId]);
            }
        }

        if (isset($params['tag_ids'])) {
            CmsTagLogic::syncArticleTags((int) $params['id'], (array) $params['tag_ids']);
        }
        // 产品或服务改 slug 后旧地址不能继续可访问
        if ('' !== $oldSlug && $oldSlug !== (string) ($data['slug'] ?? '')) {
            SeoSnapshotService::removeArticle((int) $params['id'], $oldSlug);
        }
        SeoSnapshotService::syncArticle((int) $params['id']);

        return true;
    }

    /**
     * 删除文章（物理删除）
     *
     * 文章是评论的宿主，删文章不删评论：评论留着才能回溯这篇文章发过什么，
     * 前台按文章是否在册过滤，删掉的文章其评论自然不再出现。
     *
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) $params['id'])));

        // 先取 slug：文章删除后就查不到旧别名，slug 目录会残留成可访问的孤儿页
        $slugs = CmsArticle::whereIn('id', $ids)->column('slug', 'id');
        // 正文随文章物理删除，别在正文表里留孤儿行
        $contentIds = CmsArticle::whereIn('id', $ids)->column('content_id');
        CmsArticle::destroy($ids);
        CmsContent::removeByIds($contentIds);

        foreach ($ids as $id) {
            SeoSnapshotService::removeArticle((int) $id, (string) ($slugs[$id] ?? ''));
        }

        return true;
    }

    /**
     * 单字段更新（标题、排序、状态、置顶、推荐、允许评论、虚拟浏览量）
     *
     * @param array $params
     * @return array
     */
    public function update(array $params): array
    {
        $ids   = array_values(array_filter(array_map('intval', (array) $params['id'])));
        $field = (string) $params['update_field'];
        $value = $params['update_value'];

        if (in_array($field, ['status', 'is_top', 'is_recommend', 'is_comment'], true)) {
            $value = (int) $value;
        } elseif ('click_virtual' === $field) {
            $value = max(0, (int) $value);
        }

        // 状态是多值的：发布 / 隐藏 / 草稿 / 定时，不能像普通开关那样一把梭更新
        if ('status' === $field) {
            $this->updateStatus($ids, $value, !empty($params['publish_now']));

            foreach ($ids as $id) {
                SeoSnapshotService::syncArticle((int) $id);
            }

            return ['id' => $ids, 'updated' => true];
        }

        CmsArticle::whereIn('id', $ids)->update([
            $field => $value,
        ]);

        foreach ($ids as $id) {
            SeoSnapshotService::syncArticle((int) $id);
        }

        return ['id' => $ids, 'updated' => true];
    }

    /**
     * 更新文章状态
     *
     * 「发布」有两种口径：列表点发布是立即发布（publish_now=1），
     * 编辑页把状态切到已发布但发布时间还在未来，则落定时发布，等时间到了由 publishDue 转正。
     *
     * @param array $ids
     * @param int   $status
     * @param bool  $publishNow
     */
    protected function updateStatus(array $ids, int $status, bool $publishNow): void
    {
        $now = date('Y-m-d H:i:s');

        if (CmsArticleStatusEnum::PUBLISHED->value === $status && $publishNow) {
            CmsArticle::whereIn('id', $ids)->update([
                'status'       => CmsArticleStatusEnum::PUBLISHED->value,
                'publish_time' => $now,
            ]);

            return;
        }

        if (CmsArticleStatusEnum::SCHEDULED->value === $status) {
            $count = CmsArticle::whereIn('id', $ids)
                ->where('publish_time', '>', $now)
                ->count();
            if ($count !== count($ids)) {
                throw new BusinessException('定时发布需先设置晚于当前时间的发布时间');
            }
            CmsArticle::whereIn('id', $ids)->update(['status' => $status]);

            return;
        }

        // 普通「发布」：发布时间在未来的仍保持定时，避免后台状态显示已发布、前台却查不到
        if (CmsArticleStatusEnum::PUBLISHED->value === $status) {
            foreach (CmsArticle::whereIn('id', $ids)->field('id,publish_time')->select() as $article) {
                $target = strtotime((string) $article->getAttr('publish_time')) > time()
                    ? CmsArticleStatusEnum::SCHEDULED->value
                    : CmsArticleStatusEnum::PUBLISHED->value;
                CmsArticle::where('id', (int) $article->getAttr('id'))->update(['status' => $target]);
            }

            return;
        }

        CmsArticle::whereIn('id', $ids)->update(['status' => $status]);
    }

    /**
     * 结算到期的定时文章
     *
     * 计划任务处理器和前台读取都会调用；没有常驻 cron 时，读者打开页面也能让到期稿上线。
     *
     * @return int 本次转为已发布的文章数
     */
    public static function publishDue(): int
    {
        return CmsArticle::where('status', CmsArticleStatusEnum::SCHEDULED->value)
            ->where('publish_time', '<=', date('Y-m-d H:i:s'))
            ->update(['status' => CmsArticleStatusEnum::PUBLISHED->value]);
    }

    /**
     * 栏目及其全部下级 id（含自身）
     *
     * 一次性取全表 pid 映射后往下展开，避免逐级递归查库。
     *
     * @param int $cid
     * @return array
     */
    protected function categoryWithChildren(int $cid): array
    {
        $childrenMap = [];
        foreach (CmsCategory::field('id,pid')->select()->toArray() as $row) {
            $childrenMap[(int) $row['pid']][] = (int) $row['id'];
        }

        $ids = [$cid];
        for ($i = 0; $i < count($ids); $i++) {
            foreach ($childrenMap[$ids[$i]] ?? [] as $child) {
                // 脏数据里出现 pid 环时靠这句去重，否则无限循环
                if (!in_array($child, $ids, true)) {
                    $ids[] = $child;
                }
            }
        }

        return $ids;
    }

    /**
     * 前台行归一：浏览量并成一列，后台内部列不进响应
     *
     * @param array $row
     * @return array
     */
    protected static function toFrontRow(array $row): array
    {
        $row['category_name'] = $row['category']['name'] ?? '';
        $row['category_type'] = (CmsCategoryTypeEnum::fromValue($row['category']['type'] ?? '') ?? CmsCategoryTypeEnum::NORMAL)->value;
        $row['click_count']   = (int) ($row['click_virtual'] ?? 0) + (int) ($row['click_actual'] ?? 0);

        // 虚拟/实际两列分开只服务后台统计口径；排序值前台拿到也做不了什么
        unset($row['category'], $row['click_virtual'], $row['click_actual'], $row['sort']);

        return $row;
    }

    /**
     * 栏目及其「显示中」的下级 id（含自身）
     *
     * 与后台的 categoryWithChildren 区分开：那边要让管理员看见隐藏栏目里压着的文章，
     * 这边隐藏栏目整棵子树都不进结果，否则前台能把没发布的稿件顺着父栏目翻出来。
     *
     * @param int $cid
     * @return array
     */
    protected static function visibleSubtreeIds(int $cid): array
    {
        $visible     = [];
        $childrenMap = [];
        foreach (CmsCategory::field('id,pid,status')->select()->toArray() as $row) {
            if (CmsStatusEnum::SHOW->value !== (int) $row['status']) {
                continue;
            }
            $visible[(int) $row['id']]  = true;
            $childrenMap[(int) $row['pid']][] = (int) $row['id'];
        }

        // 栏目自己被隐藏：返回空集，调用方按「这一栏没有内容」处理
        if (!isset($visible[$cid])) {
            return [];
        }

        $ids = [$cid];
        for ($i = 0; $i < count($ids); $i++) {
            foreach ($childrenMap[$ids[$i]] ?? [] as $child) {
                // 脏数据里出现 pid 环时靠这句去重，否则无限循环
                if (!in_array($child, $ids, true)) {
                    $ids[] = $child;
                }
            }
        }

        return $ids;
    }

    /**
     * 全部「显示中」栏目 id
     *
     * 前台不带栏目筛选时按这一集合收窄：挂在隐藏栏目下的文章不进全站汇总，
     * 挂在已删除栏目下的文章（cid 悬空）同样不进，否则列表会出一条没有栏目名的孤文。
     *
     * @return array
     */
    protected static function visibleCategoryIds(): array
    {
        return array_map('intval', CmsCategory::where('status', CmsStatusEnum::SHOW->value)->column('id'));
    }

    /**
     * 一页文章的标签（一次查完，不逐篇进 tagsByArticle）
     *
     * @param array $ids
     * @return array
     */
    protected function articleTags(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $rows = CmsTagMap::alias('at')
            ->join('cms_tag t', 't.id = at.tag_id')
            ->whereIn('at.article_id', $ids)
            ->where('t.status', CmsStatusEnum::SHOW->value)
            ->field('at.article_id, t.id, t.name')
            ->order(['t.sort' => 'asc', 't.id' => 'asc'])
            ->select()
            ->toArray()
        ;

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['article_id']][] = [
                'id'   => (int) $row['id'],
                'name' => $row['name'],
            ];
        }

        return $map;
    }

    /**
     * 一篇文章的已通过评论数（列表一次 GROUP BY 取完，不逐行查）
     *
     * @param array $ids
     * @return array
     */
    protected function commentCounts(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        return CmsComment::whereIn('article_id', $ids)
            ->where('audit_status', CmsAuditStatusEnum::PASSED->value)
            ->field('article_id, COUNT(*) AS num')
            ->group('article_id')
            ->select()
            ->column('num', 'article_id')
        ;
    }

    /**
     * 入库前的字段归一
     *
     * 发布时间没填就落当前时间——前台列表默认按发布时间排，留 NULL 的文章会一直沉底，
     * 管理员看不出这篇到底发没发。
     *
     * @param array $params
     * @return array
     */
    protected static function writeData(array $params): array
    {
        $publishTime = trim((string) ($params['publish_time'] ?? ''));
        $publishTs   = '' === $publishTime ? null : strtotime($publishTime);
        if (null !== $publishTs && false === $publishTs) {
            throw new BusinessException('发布时间格式不正确');
        }

        $status = CmsArticleStatusEnum::from((int) $params['status']);

        // 已发布但发布时间在未来：直接落定时发布，避免后台显示已发布、前台按时间条件又查不到
        if (CmsArticleStatusEnum::PUBLISHED === $status && null !== $publishTs && $publishTs > time()) {
            $status = CmsArticleStatusEnum::SCHEDULED;
        }

        if (CmsArticleStatusEnum::PUBLISHED === $status && null === $publishTs) {
            $publishTs = time();
        }

        if (CmsArticleStatusEnum::SCHEDULED === $status) {
            if (null === $publishTs) {
                throw new BusinessException('定时发布请选择发布时间');
            }
            // 定时时间已过（例如计划任务没跑，管理员又打开编辑页保存）：按已发布处理
            if ($publishTs <= time()) {
                $status = CmsArticleStatusEnum::PUBLISHED;
            }
        }

        $data = [
            'cid'             => (int) $params['cid'],
            'title'           => trim((string) $params['title']),
            'slug'            => self::normalizeSlug((string) ($params['slug'] ?? '')),
            'description'     => trim((string) ($params['description'] ?? '')),
            'image'           => SysFileLogic::setFileUrl(trim((string) ($params['image'] ?? ''))),
            'author'          => trim((string) ($params['author'] ?? '')),
            'link_url'        => trim((string) ($params['link_url'] ?? '')),
            'is_top'          => (int) ($params['is_top'] ?? YesNoEnum::NO->value),
            'is_recommend'    => (int) ($params['is_recommend'] ?? YesNoEnum::NO->value),
            'seo_title'       => trim((string) ($params['seo_title'] ?? '')),
            'seo_keywords'    => trim((string) ($params['seo_keywords'] ?? '')),
            'seo_description' => trim((string) ($params['seo_description'] ?? '')),
            'is_comment'      => (int) ($params['is_comment'] ?? YesNoEnum::YES->value),
            // 草稿 / 隐藏允许没有发布时间；已发布与定时发布一定有时间，前台按这一列排序与过滤
            'publish_time'    => null === $publishTs ? null : date('Y-m-d H:i:s', $publishTs),
            'click_virtual'   => max(0, (int) ($params['click_virtual'] ?? 0)),
            'sort'            => (int) ($params['sort'] ?? 0),
            'status'          => $status->value,
        ];

        if ('' !== $data['link_url'] && !preg_match('#^(https?://|mailto:|/)#i', $data['link_url'])) {
            $data['link_url'] = 'https://' . $data['link_url'];
        }

        // click_actual 只有前台详情在累加，编辑表单不接收，避免管理员手改把真实数写歪
        return $data;
    }

    /**
     * 归一访问别名：只接受小写字母、数字、连字符，空值落 NULL
     */
    private static function normalizeSlug(string $slug): ?string
    {
        $slug = strtolower(trim($slug));
        if ('' === $slug) {
            return null;
        }
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new BusinessException('访问别名只能使用小写字母、数字和连字符');
        }

        return $slug;
    }

    /**
     * 访问别名全局唯一；编辑时忽略自身
     */
    private static function assertSlugUnique(?string $slug, int $ignoreId = 0): void
    {
        if (null === $slug || '' === $slug) {
            return;
        }

        $query = CmsArticle::where('slug', $slug);
        if ($ignoreId > 0) {
            $query->where('id', '<>', $ignoreId);
        }
        if (!$query->findOrEmpty()->isEmpty()) {
            throw new BusinessException('访问别名已被其他文章占用');
        }
    }
}
