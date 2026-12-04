<?php

declare(strict_types=1);

namespace app\common\logic\sys;

use app\common\model\sys\SysNotice;
use think\exception\HttpException;

/**
 * 系统通知场景配置
 */
class SysNoticeLogic
{
    /**
     * 列表
     */
    public static function lists(array $params): array
    {
        $pageNo   = max(1, (int) ($params['page_no'] ?? 1));
        $pageSize = min(100, max(1, (int) ($params['page_size'] ?? 20)));

        $query = SysNotice::order(['id' => 'desc']);
        if (!empty($params['scene'])) {
            $query->whereLike('scene', '%' . trim((string) $params['scene']) . '%');
        }
        if (!empty($params['name'])) {
            $query->whereLike('name', '%' . trim((string) $params['name']) . '%');
        }
        if (isset($params['status']) && '' !== $params['status']) {
            $query->where('status', (int) $params['status']);
        }

        $count = (clone $query)->count();
        $lists = $query->page($pageNo, $pageSize)->select()->toArray();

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
        $row = SysNotice::findOrEmpty((int) ($params['id'] ?? 0));

        return $row->isEmpty() ? [] : $row->toArray();
    }

    /**
     * 新增
     */
    public static function add(array $params): array
    {
        $data = self::writeData($params);
        if (SysNotice::where('scene', $data['scene'])->count() > 0) {
            throw new HttpException(400, '该场景标识已存在');
        }

        $row = SysNotice::create($data);

        return ['id' => (int) $row->id];
    }

    /**
     * 编辑
     */
    public static function edit(array $params): bool
    {
        $row = SysNotice::findOrEmpty((int) ($params['id'] ?? 0));
        if ($row->isEmpty()) {
            throw new HttpException(404, '通知配置不存在');
        }

        $data = self::writeData($params);
        $dup  = SysNotice::where('scene', $data['scene'])->where('id', '<>', (int) $row->id)->count();
        if ($dup > 0) {
            throw new HttpException(400, '该场景标识已存在');
        }

        $row->save($data);

        return true;
    }

    /**
     * 删除
     */
    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) ($params['id'] ?? []))));
        if (!empty($ids)) {
            SysNotice::destroy($ids);
        }

        return true;
    }

    /**
     * 发送测试通知
     */
    public static function sendTest(array $params): bool
    {
        $row = SysNotice::findOrEmpty((int) ($params['id'] ?? 0));
        if ($row->isEmpty()) {
            throw new HttpException(404, '通知配置不存在');
        }

        \app\common\service\sys\NoticeService::send((string) $row->scene, [
            '时间' => date('Y-m-d H:i:s'),
            '内容' => '这是一条测试通知',
        ]);

        return true;
    }

    /**
     * 写入字段整理
     */
    private static function writeData(array $params): array
    {
        $channels = (array) ($params['channels'] ?? []);
        $channels = array_values(array_intersect(['site', 'mail', 'sms', 'dingtalk'], $channels));

        return [
            'scene'     => trim((string) ($params['scene'] ?? '')),
            'name'      => trim((string) ($params['name'] ?? '')),
            'channels'  => implode(',', $channels),
            'receivers' => trim((string) ($params['receivers'] ?? '')),
            'template'  => (string) ($params['template'] ?? ''),
            'status'    => (int) ($params['status'] ?? 1),
            'remark'    => trim((string) ($params['remark'] ?? '')),
        ];
    }
}
