<?php

declare(strict_types=1);

namespace app\common\logic\maint;

use app\BaseLogic;
use app\common\exception\BusinessException;
use app\common\model\maint\MaintQueueTask;
use think\facade\Db;

/**
 * 消息队列任务逻辑（后台列表 / 详情 / 删除 / 统计）
 */
class MaintQueueTaskLogic extends BaseLogic
{
    /**
     * 任务列表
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

        $count = MaintQueueTask::where($where)->count();
        $lists = MaintQueueTask::where($where)
            ->order($sortField, $sortOrder)
            ->page($pageNo, $pageSize)
            ->select()
            ->each(function (MaintQueueTask $item): MaintQueueTask {
                $item->append(['status_desc']);
                $payload = json_decode((string) $item->getAttr('payload'), true);
                $item->setAttr('payload_arr', is_array($payload) ? $payload : []);

                return $item;
            })
            ->toArray();

        return [
            'lists' => $lists,
            'count' => $count,
        ];
    }

    /**
     * 任务详情
     *
     * @param array $params
     * @return array
     */
    public function detail(array $params): array
    {
        $id  = (int) ($params['id'] ?? 0);
        $row = MaintQueueTask::find($id);
        if (null === $row) {
            throw new BusinessException('任务不存在');
        }
        $row->append(['status_desc']);
        $payload = json_decode((string) $row->getAttr('payload'), true);
        $row->setAttr('payload_arr', is_array($payload) ? $payload : []);

        return $row->toArray();
    }

    /**
     * 删除任务（物理删除）
     *
     * @param array $params
     * @return bool
     */
    public function delete(array $params): bool
    {
        $ids = is_array($params['id']) ? $params['id'] : [$params['id']];
        // 空参会落成 ['']，过滤掉才不会「一条没删中却报删除成功」
        $ids = array_filter(array_map('intval', $ids));
        if (empty($ids)) {
            throw new BusinessException('参数错误');
        }
        MaintQueueTask::destroy($ids);

        return true;
    }

    /**
     * 队列状态统计（各队列待处理/成功/失败数量）
     *
     * @return array
     */
    public static function stat(): array
    {
        $counts = Db::name('maint_queue_task')
            ->field('queue, COUNT(*) AS total, SUM(status = 0) AS pending, SUM(status = 2) AS done, SUM(status = 3) AS failed')
            ->group('queue')
            ->select()
            ->toArray();

        foreach ($counts as &$item) {
            $item['total']   = round((float) $item['total'], 2);
            $item['pending'] = round((float) $item['pending'], 2);
            $item['done']    = round((float) $item['done'], 2);
            $item['failed']  = round((float) $item['failed'], 2);
        }
        unset($item);

        return $counts;
    }
}
