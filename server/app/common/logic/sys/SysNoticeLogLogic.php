<?php

declare(strict_types=1);

namespace app\common\logic\sys;

use app\common\model\sys\SysNoticeLog;

/**
 * 系统通知发送记录
 */
class SysNoticeLogLogic
{
    /**
     * 列表
     */
    public static function lists(array $params): array
    {
        $pageNo   = max(1, (int) ($params['page_no'] ?? 1));
        $pageSize = min(100, max(1, (int) ($params['page_size'] ?? 20)));

        $query = SysNoticeLog::order(['id' => 'desc']);
        foreach (['scene', 'channel', 'receiver'] as $field) {
            if (!empty($params[$field])) {
                $query->whereLike($field, '%' . trim((string) $params[$field]) . '%');
            }
        }
        if (isset($params['status']) && '' !== $params['status']) {
            $query->where('status', (int) $params['status']);
        }

        $count = (clone $query)->count();
        $lists = $query->page($pageNo, $pageSize)->append(['channel_desc', 'status_desc'])->select()->toArray();

        return [
            'lists'     => $lists,
            'count'     => $count,
            'page_no'   => $pageNo,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 详情
     */
    public static function detail(array $params): array
    {
        $row = SysNoticeLog::findOrEmpty((int) ($params['id'] ?? 0));

        return $row->isEmpty() ? [] : $row->append(['channel_desc', 'status_desc'])->toArray();
    }
}
