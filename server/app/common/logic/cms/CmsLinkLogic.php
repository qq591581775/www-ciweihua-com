<?php

declare(strict_types=1);

namespace app\common\logic\cms;

use app\BaseLogic;
use app\common\enum\cms\CmsStatusEnum;
use app\common\exception\BusinessException;
use app\common\logic\sys\SysFileLogic;
use app\common\model\cms\CmsLink;

/**
 * 内容友情链接逻辑
 */
class CmsLinkLogic extends BaseLogic
{
    protected const APPEND_FIELDS = ['status_desc', 'status_color'];

    public static function stat(): array
    {
        return [
            'total' => CmsLink::count(),
            'show'  => CmsLink::where('status', CmsStatusEnum::SHOW->value)->count(),
        ];
    }

    public function lists(array $params = []): array
    {
        $where = $this->buildWhere($params, [
            'id'         => 'int',
            'name'       => 'like',
            'group_name' => 'like',
            'status'     => 'int',
        ]);

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = CmsLink::where($where)->count();
        $lists = CmsLink::where($where)
            ->append(self::APPEND_FIELDS)
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->select()
            ->toArray()
        ;

        return ['lists' => $lists, 'count' => $count];
    }

    public static function detail(int $id): array
    {
        $link = CmsLink::findOrEmpty($id);
        if ($link->isEmpty()) {
            throw new BusinessException('友情链接不存在');
        }

        return $link->append(self::APPEND_FIELDS)->toArray();
    }

    public static function add(array $params): array
    {
        $link = CmsLink::create([
            'name'        => trim((string) $params['name']),
            'url'         => trim((string) $params['url']),
            'logo'        => SysFileLogic::setFileUrl(trim((string) ($params['logo'] ?? ''))),
            'group_name'  => trim((string) ($params['group_name'] ?? '')),
            'description' => trim((string) ($params['description'] ?? '')),
            'sort'        => (int) ($params['sort'] ?? 0),
            'status'      => (int) ($params['status'] ?? CmsStatusEnum::SHOW->value),
        ]);

        return ['id' => (int) $link->id];
    }

    public static function edit(array $params): bool
    {
        $link = CmsLink::findOrEmpty((int) $params['id']);
        if ($link->isEmpty()) {
            throw new BusinessException('友情链接不存在');
        }

        $link->save([
            'name'        => trim((string) $params['name']),
            'url'         => trim((string) $params['url']),
            'logo'        => SysFileLogic::setFileUrl(trim((string) ($params['logo'] ?? ''))),
            'group_name'  => trim((string) ($params['group_name'] ?? '')),
            'description' => trim((string) ($params['description'] ?? '')),
            'sort'        => (int) ($params['sort'] ?? 0),
            'status'      => (int) ($params['status'] ?? CmsStatusEnum::SHOW->value),
        ]);

        return true;
    }

    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) $params['id'])));
        CmsLink::destroy($ids);

        return true;
    }

    public static function update(array $params): bool
    {
        $link = CmsLink::findOrEmpty((int) $params['id']);
        if ($link->isEmpty()) {
            throw new BusinessException('友情链接不存在');
        }

        $field = (string) $params['update_field'];
        if (!in_array($field, ['name', 'group_name', 'sort', 'status'], true)) {
            throw new BusinessException('不支持的字段');
        }

        $value = in_array($field, ['sort', 'status'], true)
            ? (int) $params['update_value']
            : trim((string) $params['update_value']);
        $link->save([$field => $value]);

        return true;
    }

    /**
     * 前台按分组获取友链
     *
     * @return array
     */
    public static function frontList(): array
    {
        $rows = CmsLink::where('status', CmsStatusEnum::SHOW->value)
            ->field('id,name,url,logo,group_name,description')
            ->order(['group_name' => 'asc', 'sort' => 'asc', 'id' => 'asc'])
            ->select()
            ->toArray()
        ;

        $groups = [];
        foreach ($rows as $row) {
            $group = $row['group_name'] ?: '默认';
            $groups[$group][] = $row;
        }

        return $groups;
    }
}
