<?php

declare(strict_types=1);

namespace app\common\logic\cms;

use app\BaseLogic;
use app\common\enum\cms\CmsStatusEnum;
use app\common\exception\BusinessException;
use app\common\model\cms\CmsNav;

/**
 * 站点导航逻辑
 *
 * header：顶部导航，pid 固定为 0，只放链接；
 * footer：底部导航，pid=0 是分组（如「产品与服务」），分组下挂链接。
 */
class CmsNavLogic extends BaseLogic
{
    protected const APPEND_FIELDS = ['status_desc', 'status_color', 'position_desc', 'type_desc'];

    public static function stat(): array
    {
        return [
            'total' => CmsNav::count(),
            'show'  => CmsNav::where('status', CmsStatusEnum::SHOW->value)->count(),
        ];
    }

    public function lists(array $params = []): array
    {
        $where = $this->buildWhere($params, [
            'id'       => 'int',
            'position' => 'str',
            'type'     => 'str',
            'name'     => 'like',
            'status'   => 'int',
        ]);

        $rows = CmsNav::where($where)
            ->append(self::APPEND_FIELDS)
            ->order(['sort' => 'asc', 'id' => 'asc'])
            ->select()
            ->toArray()
        ;

        return ['lists' => $rows, 'count' => count($rows)];
    }

    public static function detail(int $id): array
    {
        $nav = CmsNav::findOrEmpty($id);
        if ($nav->isEmpty()) {
            throw new BusinessException('导航不存在');
        }

        return $nav->append(self::APPEND_FIELDS)->toArray();
    }

    public static function add(array $params): array
    {
        self::checkParent($params);

        $nav = CmsNav::create(self::payload($params));

        return ['id' => (int) $nav->id];
    }

    public static function edit(array $params): bool
    {
        $nav = CmsNav::findOrEmpty((int) $params['id']);
        if ($nav->isEmpty()) {
            throw new BusinessException('导航不存在');
        }

        self::checkParent($params, (int) $nav->id);

        $nav->save(self::payload($params));

        return true;
    }

    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) $params['id'])));
        if (empty($ids)) {
            throw new BusinessException('参数缺失');
        }

        // 删除分组时连带删除其下链接，避免留下无父级的孤儿记录
        $childIds = CmsNav::whereIn('pid', $ids)->column('id');
        CmsNav::destroy(array_values(array_unique([...$ids, ...$childIds])));

        return true;
    }

    public static function update(array $params): bool
    {
        $nav = CmsNav::findOrEmpty((int) $params['id']);
        if ($nav->isEmpty()) {
            throw new BusinessException('导航不存在');
        }

        $field = (string) $params['update_field'];
        if (!in_array($field, ['name', 'url', 'sort', 'status'], true)) {
            throw new BusinessException('不支持的字段');
        }

        $value = in_array($field, ['sort', 'status'], true)
            ? (int) $params['update_value']
            : trim((string) $params['update_value']);

        $nav->save([$field => $value]);

        return true;
    }

    /**
     * 前台导航：顶部平铺，底部分组
     *
     * @return array
     */
    public static function frontList(): array
    {
        $rows = CmsNav::where('status', CmsStatusEnum::SHOW->value)
            ->field('id,pid,position,type,name,url,icon,target,sort')
            ->order(['sort' => 'asc', 'id' => 'asc'])
            ->select()
            ->toArray()
        ;

        $header = [];
        $footer = [];
        $groups = [];

        foreach ($rows as $row) {
            if ('header' === $row['position'] && 0 === (int) $row['pid']) {
                $header[] = self::formatItem($row);
                continue;
            }
            if ('footer' === $row['position'] && 0 === (int) $row['pid']) {
                $item            = self::formatItem($row);
                $item['children'] = [];
                $footer[]        = $item;
                $groups[(int) $row['id']] = count($footer) - 1;
            }
        }

        foreach ($rows as $row) {
            $pid = (int) $row['pid'];
            if ('footer' === $row['position'] && 0 !== $pid && isset($groups[$pid])) {
                $footer[$groups[$pid]]['children'][] = self::formatItem($row);
            }
        }

        return ['header' => $header, 'footer' => $footer];
    }

    private static function payload(array $params): array
    {
        return [
            'position' => (string) ($params['position'] ?? 'header'),
            'pid'      => (int) ($params['pid'] ?? 0),
            'type'     => (string) ($params['type'] ?? 'link'),
            'name'     => trim((string) ($params['name'] ?? '')),
            'url'      => trim((string) ($params['url'] ?? '')),
            'icon'     => trim((string) ($params['icon'] ?? '')),
            'target'   => (string) ($params['target'] ?? '_self'),
            'sort'     => (int) ($params['sort'] ?? 0),
            'status'   => (int) ($params['status'] ?? CmsStatusEnum::SHOW->value),
        ];
    }

    private static function formatItem(array $row): array
    {
        return [
            'id'       => (int) $row['id'],
            'name'     => (string) $row['name'],
            'url'      => (string) $row['url'],
            'icon'     => (string) $row['icon'],
            'target'   => (string) $row['target'],
            'type'     => (string) $row['type'],
        ];
    }

    private static function checkParent(array $params, int $id = 0): void
    {
        $position = (string) ($params['position'] ?? 'header');
        $type     = (string) ($params['type'] ?? 'link');
        $pid      = (int) ($params['pid'] ?? 0);

        if ('header' === $position && 0 !== $pid) {
            throw new BusinessException('头部导航不支持子级');
        }
        if ('header' === $position && 'group' === $type) {
            throw new BusinessException('头部导航请选择链接类型');
        }
        if ('link' === $type && '' === trim((string) ($params['url'] ?? ''))) {
            throw new BusinessException('请填写链接地址');
        }
        if ($pid === $id && $id > 0) {
            throw new BusinessException('不能选择自己作为父级');
        }
        if (0 !== $pid) {
            $parent = CmsNav::findOrEmpty($pid);
            if ($parent->isEmpty() || 'group' !== $parent['type'] || $parent['position'] !== $position) {
                throw new BusinessException('父级分组不存在');
            }
        }
    }
}
