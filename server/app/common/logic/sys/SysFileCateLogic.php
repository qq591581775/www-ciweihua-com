<?php

declare(strict_types=1);

namespace app\common\logic\sys;

use app\BaseLogic;
use app\common\model\sys\SysFile;
use app\common\model\sys\SysFileCate;

/**
 * 文件分类逻辑（对应 sys_file_cate 表）
 */
class SysFileCateLogic extends BaseLogic
{
    /**
     * 文件分类列表（树形）
     *
     * @param array $params
     * @return array
     */
    public static function lists(array $params = []): array
    {
        $where = [];
        if (!empty($params['type'])) {
            $where[] = ['type', '=', (int) $params['type']];
        }

        $lists = (new SysFileCate())
            ->field(['id', 'pid', 'type', 'name'])
            ->where($where)
            ->order('id', 'asc')
            ->select()
            ->toArray()
        ;

        $lists = linear_to_tree($lists, 'children');

        return [
            'lists' => $lists,
            'count' => \count($lists),
        ];
    }

    /**
     * 添加文件分类
     *
     * @param array $params
     * @return int 新分类 ID
     */
    public static function add(array $params): int
    {
        $cate = SysFileCate::create([
            'pid'  => (int) ($params['pid'] ?? 0),
            'type' => (int) ($params['type'] ?? 10),
            'name' => (string) $params['name'],
        ]);

        return (int) $cate->id;
    }

    /**
     * 编辑文件分类（改名）
     *
     * @param array $params
     */
    public static function edit(array $params): void
    {
        SysFileCate::update([
            'name' => (string) $params['name'],
        ], ['id' => (int) $params['id']]);
    }

    /**
     * 删除文件分类及其下文件
     *
     * 分类含所有子节点一并删除，被这些分类引用的文件也级联删除。
     *
     * @param array $params
     */
    public static function delete(array $params): void
    {
        $id  = (int) $params['id'];
        $ids = self::childIds($id);
        $ids[] = $id;

        // 先删文件（涉及存储驱动），再删分类
        $fileIds = (new SysFile())->whereIn('cid', $ids)->column('id');
        if (!empty($fileIds)) {
            SysFileLogic::delete(['ids' => $fileIds]);
        }

        SysFileCate::destroy($ids);
    }

    /**
     * 获取所有子分类 ID（递归）
     *
     * @param int $parentId
     * @return array
     */
    public static function childIds(int $parentId): array
    {
        $childIds = SysFileCate::where('pid', $parentId)->column('id');
        if (empty($childIds)) {
            return [];
        }

        $allChildIds = array_map('intval', $childIds);
        foreach ($childIds as $childId) {
            $allChildIds = array_merge($allChildIds, self::childIds((int) $childId));
        }

        return $allChildIds;
    }
}
