<?php

declare(strict_types=1);

namespace app\common\logic\maint;

use app\BaseLogic;
use app\common\model\maint\MaintQueueLog;

/**
 * 消息队列执行日志逻辑（后台列表）
 */
class MaintQueueLogLogic extends BaseLogic
{
    /**
     * 日志列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params): array
    {
        $where = $this->buildWhere($params, [
            'queue'  => 'str',
            'status' => 'int',
        ]);
        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = MaintQueueLog::where($where)->count();
        $lists = MaintQueueLog::where($where)
            ->order($sortField, $sortOrder)
            ->page($pageNo, $pageSize)
            ->select()
            ->each(function (MaintQueueLog $item): MaintQueueLog {
                $item->append(['status_desc']);

                return $item;
            })
            ->toArray();

        return [
            'lists' => $lists,
            'count' => $count,
        ];
    }
}
