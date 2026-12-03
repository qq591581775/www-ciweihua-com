<?php

declare(strict_types=1);

namespace app\common\logic\cms;

use app\BaseLogic;
use app\common\exception\BusinessException;
use app\common\model\cms\CmsGuestbook;

/**
 * 内容留言板逻辑
 */
class CmsGuestbookLogic extends BaseLogic
{
    public static function stat(): array
    {
        return [
            'total'   => CmsGuestbook::count(),
            'pending' => CmsGuestbook::where('status', 0)->count(),
            'replied' => CmsGuestbook::where('status', 1)->count(),
        ];
    }

    public function lists(array $params = []): array
    {
        $where = $this->buildWhere($params, [
            'id'     => 'int',
            'name'   => 'like',
            'status' => 'int',
        ]);

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = CmsGuestbook::where($where)->count();
        $lists = CmsGuestbook::where($where)
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->select()
            ->toArray()
        ;

        return ['lists' => $lists, 'count' => $count];
    }

    /**
     * 前台留言墙（不含联系方式，未回复的留言也展示但带待回复状态）
     *
     * @param array $params
     * @return array
     */
    public function frontLists(array $params = []): array
    {
        [$pageNo, $pageSize] = $this->buildFrontParams($params);

        $query = CmsGuestbook::field('id,name,content,reply,reply_time,status,create_time');

        $count = (clone $query)->count();
        $lists = $query
            ->order('id', 'desc')
            ->page($pageNo, $pageSize)
            ->select()
            ->toArray()
        ;

        return [
            'lists'     => $lists,
            'count'     => $count,
            'page_no'   => $pageNo,
            'page_size' => $pageSize,
        ];
    }

    public static function detail(int $id): array
    {
        $gb = CmsGuestbook::findOrEmpty($id);
        if ($gb->isEmpty()) {
            throw new BusinessException('留言不存在');
        }

        return $gb->toArray();
    }

    /**
     * 前台提交留言
     *
     * @param array $params
     * @return array
     */
    public static function add(array $params): array
    {
        $gb = CmsGuestbook::create([
            'name'    => trim((string) $params['name']),
            'contact' => trim((string) ($params['contact'] ?? '')),
            'content' => trim((string) $params['content']),
            'status'  => 0,
        ]);

        return ['id' => (int) $gb->id];
    }

    /**
     * 回复留言
     *
     * @param array $params
     * @return bool
     */
    public static function reply(array $params): bool
    {
        $gb = CmsGuestbook::findOrEmpty((int) $params['id']);
        if ($gb->isEmpty()) {
            throw new BusinessException('留言不存在');
        }

        $gb->save([
            'reply'      => trim((string) $params['reply']),
            'reply_time' => date('Y-m-d H:i:s'),
            'status'     => 1,
        ]);

        return true;
    }

    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) $params['id'])));
        CmsGuestbook::destroy($ids);

        return true;
    }
}
