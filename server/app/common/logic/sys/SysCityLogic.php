<?php

declare(strict_types=1);

namespace app\common\logic\sys;

use app\common\model\sys\SysCity;
use think\exception\HttpException;

/**
 * 行政区划管理
 */
class SysCityLogic
{
    /**
     * 列表（按上级筛选，默认返回省级）
     *
     * @param array $params
     * @return array
     */
    public static function lists(array $params): array
    {
        $pageNo   = max(1, (int) ($params['page_no'] ?? 1));
        $pageSize = min(200, max(1, (int) ($params['page_size'] ?? 20)));

        $query = SysCity::order(['sort' => 'desc', 'id' => 'asc']);
        if (isset($params['pid']) && '' !== $params['pid']) {
            $query->where('pid', (int) $params['pid']);
        }
        if (isset($params['level']) && '' !== $params['level']) {
            $query->where('level', (int) $params['level']);
        }
        if (!empty($params['name'])) {
            $query->whereLike('name', '%' . trim((string) $params['name']) . '%');
        }
        if (!empty($params['code'])) {
            $query->whereLike('code', '%' . trim((string) $params['code']) . '%');
        }

        $count = (clone $query)->count();
        $lists = $query->page($pageNo, $pageSize)->append(['level_desc'])->select()->toArray();

        return [
            'lists'     => $lists,
            'count'     => $count,
            'page_no'   => $pageNo,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 全量树（下拉与级联选择用）
     *
     * @return array
     */
    public static function tree(): array
    {
        $rows = SysCity::order(['sort' => 'desc', 'id' => 'asc'])
            ->field(['id', 'pid', 'name', 'code', 'level', 'is_hot', 'status'])
            ->select()
            ->toArray();

        return linear_to_tree($rows, 'children');
    }

    /**
     * 详情
     */
    public static function detail(array $params): array
    {
        $row = SysCity::findOrEmpty((int) ($params['id'] ?? 0));

        return $row->isEmpty() ? [] : $row->append(['level_desc'])->toArray();
    }

    /**
     * 新增
     */
    public static function add(array $params): array
    {
        $city = SysCity::create(self::writeData($params));

        return ['id' => (int) $city->id];
    }

    /**
     * 编辑
     */
    public static function edit(array $params): bool
    {
        $city = SysCity::findOrEmpty((int) ($params['id'] ?? 0));
        if ($city->isEmpty()) {
            throw new HttpException(404, '行政区不存在');
        }

        $data = self::writeData($params);
        if ((int) $data['pid'] === (int) $city->id) {
            throw new HttpException(400, '上级不能是自己');
        }

        $city->save($data);

        return true;
    }

    /**
     * 删除（有下级时先删下级）
     */
    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) ($params['id'] ?? []))));
        if (empty($ids)) {
            return true;
        }

        $hasChild = SysCity::whereIn('pid', $ids)->count();
        if ($hasChild > 0) {
            throw new HttpException(400, '该行政区下还有下级，请先删除下级');
        }

        SysCity::destroy($ids);

        return true;
    }

    /**
     * 写入字段整理
     */
    private static function writeData(array $params): array
    {
        $pid   = (int) ($params['pid'] ?? 0);
        $level = (int) ($params['level'] ?? 0);
        if ($level <= 0) {
            $level = 0 === $pid ? 1 : min(4, (int) SysCity::where('id', $pid)->value('level') + 1);
        }

        return [
            'pid'    => $pid,
            'name'   => trim((string) ($params['name'] ?? '')),
            'code'   => trim((string) ($params['code'] ?? '')),
            'level'  => $level,
            'is_hot' => (int) ($params['is_hot'] ?? 0),
            'sort'   => (int) ($params['sort'] ?? 0),
            'status' => (int) ($params['status'] ?? 1),
        ];
    }
}
