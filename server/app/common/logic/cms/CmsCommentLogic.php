<?php

declare(strict_types=1);

namespace app\common\logic\cms;

use app\BaseLogic;
use app\common\enum\cms\CmsArticleStatusEnum;
use app\common\enum\cms\CmsAuditStatusEnum;
use app\common\enum\YesNoEnum;
use app\common\exception\BusinessException;
use app\common\model\cms\CmsArticle;
use app\common\model\cms\CmsComment;
use app\common\model\user\User;

/**
 * 内容评论逻辑（后台：审核与删除）
 *
 * 后台没有新增/编辑：评论只能由登录用户在文章下发，代用户写一条评论等于伪造互动。
 */
class CmsCommentLogic extends BaseLogic
{
    // 关联只带展示列：整行 user 会把 password 哈希塞进响应，整行文章会把 mediumtext 正文塞进响应
    protected const USER_FIELDS = ['id', 'username'];

    protected const ARTICLE_FIELDS = ['id', 'title'];

    protected const APPEND_FIELDS = ['audit_status_desc', 'audit_status_color'];

    // 列表筛选项（与后台列表的栏目一一对应）
    protected const LISTS_WHERE = [
        'id'          => 'int',
        'article_id'  => 'int',
        'pid'         => 'int',
        'user_id'     => 'int',
        'content'     => 'like',
        'audit_status' => 'int',
        'create_time' => 'time',
        'update_time' => 'time',
    ];

    /**
     * 评论列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params = []): array
    {
        $where = $this->buildWhere($params, self::LISTS_WHERE);

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $query = $this->applyUserKeyword(CmsComment::where($where), trim((string) ($params['user_name'] ?? '')));

        $count = (clone $query)->count();
        $lists = $query
            ->with([
                'user'    => fn ($q) => $q->field(self::USER_FIELDS),
                'article' => fn ($q) => $q->field(self::ARTICLE_FIELDS),
            ])
            ->append(self::APPEND_FIELDS)
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->select()
            ->toArray()
        ;

        foreach ($lists as &$item) {
            $item['username']      = $item['user']['username'] ?? '';
            $item['article_title'] = $item['article']['title'] ?? '';
        }
        unset($item);

        return [
            'lists'  => $lists,
            'count'  => $count,
            // 状态页签的总数：条件里不能带 audit_status，否则点了某个页签其余页签全归零
            'extend' => $this->statusTabCounts(array_diff_key(self::LISTS_WHERE, ['audit_status' => true]), $params),
        ];
    }

    /**
     * 前台文章评论（只给已通过审核的评论，扁平分页 + 回复对象用户名）
     *
     * 不做成树：一次拉全树等于把整篇文章的互动史塞进首屏，
     * 前台按 id 倒序分页，回复靠 reply_to 说明「回的是谁」。
     *
     * @param array $params
     * @return array
     */
    public function frontLists(array $params = []): array
    {
        [$pageNo, $pageSize] = $this->buildFrontParams($params);

        $articleId = (int) ($params['article_id'] ?? 0);
        if ($articleId <= 0) {
            return ['lists' => [], 'count' => 0, 'page_no' => $pageNo, 'page_size' => $pageSize];
        }

        // 草稿 / 定时未到点 / 已隐藏的文章，其评论同样不能从裸接口翻出来
        $article = CmsArticle::findOrEmpty($articleId);
        if (
            $article->isEmpty()
            || CmsArticleStatusEnum::PUBLISHED->value !== (int) $article->status
            || strtotime((string) $article->publish_time) > time()
        ) {
            return ['lists' => [], 'count' => 0, 'page_no' => $pageNo, 'page_size' => $pageSize];
        }

        $query = CmsComment::where([
            ['article_id', '=', $articleId],
            ['audit_status', '=', CmsAuditStatusEnum::PASSED->value],
        ]);

        $count = (clone $query)->count();
        $lists = $query
            ->field('id,pid,user_id,content,create_time')
            ->order('id', 'desc')
            ->page($pageNo, $pageSize)
            ->select()
            ->toArray()
        ;

        // 回复对象作者不一定在本页（父评论可能翻到上一页），单独取一次
        $parentAuthors = [];
        $parentIds     = array_filter(array_column($lists, 'pid'));
        if (!empty($parentIds)) {
            $parentAuthors = CmsComment::whereIn('id', $parentIds)->column('user_id', 'id');
        }

        $names    = $this->userNames(array_merge(array_column($lists, 'user_id'), array_values($parentAuthors)));
        foreach ($lists as &$item) {
            $item['username'] = $names[$item['user_id']] ?? '';
            $item['reply_to'] = $names[$parentAuthors[$item['pid']] ?? 0] ?? '';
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
     * 前台发表评论（登录用户，落库即进后台审核队列）
     *
     * @param int   $userId
     * @param array $params
     * @return array
     */
    public static function frontAdd(int $userId, array $params): array
    {
        $article = CmsArticle::findOrEmpty((int) $params['article_id']);
        if (
            $article->isEmpty()
            || CmsArticleStatusEnum::PUBLISHED->value !== (int) $article->status
            || strtotime((string) $article->publish_time) > time()
        ) {
            throw new BusinessException('文章不存在或已下架');
        }
        if (YesNoEnum::YES->value !== (int) $article->is_comment) {
            throw new BusinessException('这篇文章已关闭评论');
        }

        $pid = (int) ($params['pid'] ?? 0);
        if (
            $pid > 0
            && CmsComment::where('id', $pid)->where('article_id', (int) $article->id)->findOrEmpty()->isEmpty()
        ) {
            // 只认同一篇文章下的评论：跨文章挂父能把一条评论复制到全站评论区
            throw new BusinessException('回复的评论不存在');
        }

        $comment = CmsComment::create([
            'article_id'   => (int) $article->id,
            'pid'          => $pid,
            'user_id'      => $userId,
            'content'      => trim((string) $params['content']),
            'ip'           => mb_substr((string) request()->ip(), 0, 45),
            'audit_status' => CmsAuditStatusEnum::PENDING->value,
        ]);

        return ['id' => (int) $comment->id];
    }

    /**
     * 评论详情
     *
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        $detail = CmsComment::with([
            'user'    => fn ($q) => $q->field(self::USER_FIELDS),
            'article' => fn ($q) => $q->field(self::ARTICLE_FIELDS),
        ])
            ->where('id', (int) $params['id'])
            ->append(self::APPEND_FIELDS)
            ->findOrEmpty()
            ->toArray()
        ;

        if (!empty($detail)) {
            $detail['username']      = $detail['user']['username'] ?? '';
            $detail['article_title'] = $detail['article']['title'] ?? '';
        }

        return $detail;
    }

    /**
     * 审核评论（状态与审核意见一次写入）
     *
     * @param array $params
     * @return bool
     */
    public static function audit(array $params): bool
    {
        $comment = CmsComment::findOrEmpty((int) $params['id']);
        if ($comment->isEmpty()) {
            throw new BusinessException('评论不存在');
        }

        $status   = (int) $params['audit_status'];
        $rejected = CmsAuditStatusEnum::REJECTED->value === $status;
        if ($rejected && '' === trim((string) ($params['audit_remark'] ?? ''))) {
            throw new BusinessException('请填写驳回原因');
        }

        $comment->save([
            'audit_status' => $status,
            'audit_remark' => trim((string) ($params['audit_remark'] ?? '')),
        ]);

        return true;
    }

    /**
     * 删除评论（物理删除）
     *
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) $params['id'])));
        if (empty($ids)) {
            throw new BusinessException('参数缺失');
        }

        CmsComment::destroy($ids);

        return true;
    }

    /**
     * 状态页签计数：一次 GROUP BY 拿全部状态的行数
     *
     * @param array $fields
     * @param array $params
     * @return array
     */
    protected function statusTabCounts(array $fields, array $params): array
    {
        $rows = $this->applyUserKeyword(
            CmsComment::where($this->buildWhere($params, $fields)),
            trim((string) ($params['user_name'] ?? ''))
        )
            ->field('audit_status, COUNT(*) AS num')
            ->group('audit_status')
            ->select()
            ->toArray()
        ;

        $counts = [];
        foreach ($rows as $row) {
            $counts['audit_status_' . (int) $row['audit_status']] = (int) $row['num'];
        }

        return array_merge(['total' => array_sum($counts)], $counts);
    }

    /**
     * 评论涉及用户的用户名（一次 IN 查询取完，不逐行查）
     *
     * 一次 IN 查询取完，避免逐行查用户表。
     *
     * @param array $ids
     * @return array
     */
    protected function userNames(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) {
            return [];
        }

        return User::whereIn('id', $ids)->column('username', 'id');
    }

    /**
     * 「用户」关键词：EXISTS 半连接，口径与 UserIdentityLogic::applyUserKeyword 一致
     *
     * 先查命中用户再拼 IN 的写法在关键词稍宽时会踩 MySQL 1390（占位符过多）。
     *
     * @param \think\db\Query $query
     * @param string          $kw
     * @return \think\db\Query
     */
    protected function applyUserKeyword($query, string $kw)
    {
        if ('' === $kw) {
            return $query;
        }

        $like  = '%' . $kw . '%';
        $conds = ['u.username LIKE ?', 'u.mobile LIKE ?', 'u.nickname LIKE ?'];
        $binds = [$like, $like, $like];
        if (ctype_digit($kw)) {
            $conds[] = 'u.id = ?';
            $binds[] = (int) $kw;
        }

        return $query->whereRaw('EXISTS (SELECT 1 FROM user u WHERE u.id = cms_comment.user_id AND ('
            . implode(' OR ', $conds) . '))', $binds);
    }
}
