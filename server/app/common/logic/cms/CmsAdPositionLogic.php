<?php

declare(strict_types=1);

namespace app\common\logic\cms;

use app\BaseLogic;
use app\common\enum\cms\CmsStatusEnum;
use app\common\exception\BusinessException;
use app\common\model\cms\CmsAd;
use app\common\model\cms\CmsAdPosition;

/**
 * 内容广告位逻辑
 */
class CmsAdPositionLogic extends BaseLogic
{
    protected const APPEND_FIELDS = ['status_desc', 'status_color'];

    public static function stat(): array
    {
        return [
            'total' => CmsAdPosition::count(),
            'show'  => CmsAdPosition::where('status', CmsStatusEnum::SHOW->value)->count(),
        ];
    }

    public function lists(array $params = []): array
    {
        $where = $this->buildWhere($params, [
            'id'     => 'int',
            'name'   => 'like',
            'code'   => 'like',
            'status' => 'int',
        ]);

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = CmsAdPosition::where($where)->count();
        $lists = CmsAdPosition::where($where)
            ->append(self::APPEND_FIELDS)
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->select()
            ->toArray()
        ;

        return ['lists' => $lists, 'count' => $count];
    }

    public static function all(): array
    {
        return CmsAdPosition::where('status', CmsStatusEnum::SHOW->value)
            ->field('id,name,code')
            ->order(['sort' => 'asc', 'id' => 'asc'])
            ->select()
            ->toArray()
        ;
    }

    public static function detail(int $id): array
    {
        $pos = CmsAdPosition::findOrEmpty($id);
        if ($pos->isEmpty()) {
            throw new BusinessException('广告位不存在');
        }

        return $pos->append(self::APPEND_FIELDS)->toArray();
    }

    public static function add(array $params): array
    {
        $code = trim((string) $params['code']);
        if (CmsAdPosition::where('code', $code)->count() > 0) {
            throw new BusinessException('广告位标识已存在');
        }

        $pos = CmsAdPosition::create([
            'name'   => trim((string) $params['name']),
            'code'   => $code,
            'width'  => (int) ($params['width'] ?? 0),
            'height' => (int) ($params['height'] ?? 0),
            'sort'   => (int) ($params['sort'] ?? 0),
            'status' => (int) ($params['status'] ?? CmsStatusEnum::SHOW->value),
        ]);

        return ['id' => (int) $pos->id];
    }

    public static function edit(array $params): bool
    {
        $pos = CmsAdPosition::findOrEmpty((int) $params['id']);
        if ($pos->isEmpty()) {
            throw new BusinessException('广告位不存在');
        }

        $code = trim((string) $params['code']);
        if (CmsAdPosition::where('code', $code)->where('id', '<>', (int) $params['id'])->count() > 0) {
            throw new BusinessException('广告位标识已存在');
        }

        $pos->save([
            'name'   => trim((string) $params['name']),
            'code'   => $code,
            'width'  => (int) ($params['width'] ?? 0),
            'height' => (int) ($params['height'] ?? 0),
            'sort'   => (int) ($params['sort'] ?? 0),
            'status' => (int) ($params['status'] ?? CmsStatusEnum::SHOW->value),
        ]);

        return true;
    }

    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) $params['id'])));

        CmsAd::whereIn('position_id', $ids)->delete();
        CmsAdPosition::destroy($ids);

        return true;
    }
}
