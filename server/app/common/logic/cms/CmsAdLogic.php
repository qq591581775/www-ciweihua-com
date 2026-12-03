<?php

declare(strict_types=1);

namespace app\common\logic\cms;

use app\BaseLogic;
use app\common\enum\cms\CmsStatusEnum;
use app\common\exception\BusinessException;
use app\common\logic\sys\SysFileLogic;
use app\common\model\cms\CmsAd;
use app\common\model\cms\CmsAdPosition;

/**
 * 内容广告逻辑
 */
class CmsAdLogic extends BaseLogic
{
    protected const APPEND_FIELDS = ['status_desc', 'status_color', 'image_desc'];

    /**
     * 按广告位标识查询有效广告（前台用）
     *
     * 只返回：status=显示、当前时间在 [start_time, end_time] 区间内（NULL 视为不限制）。
     *
     * @param string $code 广告位标识
     * @return array
     */
    public static function listByPosition(string $code): array
    {
        $position = CmsAdPosition::where('code', $code)
            ->where('status', CmsStatusEnum::SHOW->value)
            ->findOrEmpty();
        if ($position->isEmpty()) {
            return [];
        }

        $now = date('Y-m-d H:i:s');

        return CmsAd::where('position_id', $position->id)
            ->where('status', CmsStatusEnum::SHOW->value)
            ->where(function ($q) use ($now) {
                $q->whereNull('start_time')->whereOr('start_time', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('end_time')->whereOr('end_time', '>=', $now);
            })
            ->append(['image_desc'])
            ->order(['sort' => 'asc', 'id' => 'asc'])
            ->select()
            ->toArray()
        ;
    }

    /**
     * 广告统计（后台列表顶部）
     *
     * @return array
     */
    public static function stat(): array
    {
        return [
            'total' => CmsAd::count(),
            'show'  => CmsAd::where('status', CmsStatusEnum::SHOW->value)->count(),
        ];
    }

    /**
     * 广告列表（后台）
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params = []): array
    {
        $where = $this->buildWhere($params, [
            'id'          => 'int',
            'position_id' => 'int',
            'title'       => 'like',
            'status'      => 'int',
        ]);

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = CmsAd::where($where)->count();
        $lists = CmsAd::where($where)
            ->with(['position' => fn ($q) => $q->field('id,name,code')])
            ->append(self::APPEND_FIELDS)
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->select()
            ->toArray()
        ;

        foreach ($lists as &$row) {
            $row['position_name'] = $row['position']['name'] ?? '';
        }
        unset($row);

        return ['lists' => $lists, 'count' => $count];
    }

    public static function detail(int $id): array
    {
        $ad = CmsAd::findOrEmpty($id);
        if ($ad->isEmpty()) {
            throw new BusinessException('广告不存在');
        }

        return $ad->append(self::APPEND_FIELDS)->toArray();
    }

    public static function add(array $params): array
    {
        $ad = CmsAd::create(self::writeData($params));

        return ['id' => (int) $ad->id];
    }

    public static function edit(array $params): bool
    {
        $ad = CmsAd::findOrEmpty((int) $params['id']);
        if ($ad->isEmpty()) {
            throw new BusinessException('广告不存在');
        }

        $ad->save(self::writeData($params));

        return true;
    }

    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) $params['id'])));
        CmsAd::destroy($ids);

        return true;
    }

    public static function update(array $params): bool
    {
        $ad = CmsAd::findOrEmpty((int) $params['id']);
        if ($ad->isEmpty()) {
            throw new BusinessException('广告不存在');
        }

        $field = (string) $params['update_field'];
        if (!in_array($field, ['title', 'sort', 'status'], true)) {
            throw new BusinessException('不支持的字段');
        }

        $value = in_array($field, ['sort', 'status'], true)
            ? (int) $params['update_value']
            : (string) $params['update_value'];
        $ad->save([$field => $value]);

        return true;
    }

    protected static function writeData(array $params): array
    {
        return [
            'position_id' => (int) $params['position_id'],
            'title'       => trim((string) $params['title']),
            'image'       => SysFileLogic::setFileUrl(trim((string) ($params['image'] ?? ''))),
            'link_url'    => trim((string) ($params['link_url'] ?? '')),
            'sort'        => (int) ($params['sort'] ?? 0),
            'start_time'  => self::normalizeTime($params['start_time'] ?? ''),
            'end_time'    => self::normalizeTime($params['end_time'] ?? ''),
            'status'      => (int) ($params['status'] ?? CmsStatusEnum::SHOW->value),
        ];
    }

    protected static function normalizeTime(string $time): ?string
    {
        $time = trim($time);
        return '' === $time ? null : date('Y-m-d H:i:s', (int) strtotime($time));
    }
}
