<?php

declare(strict_types=1);

namespace app\common\model\cms;

use app\common\enum\cms\CmsStatusEnum;

/**
 * 内容广告位模型
 *
 * @property int    $id          主键
 * @property string $name        广告位名称
 * @property string $code        广告位标识
 * @property int    $width       建议宽度
 * @property int    $height      建议高度
 * @property int    $sort        排序
 * @property int    $status      状态
 * @property string $create_time 创建时间
 * @property string $update_time 更新时间
 */
class CmsAdPosition extends \app\BaseModel
{
    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return isset($data['status']) ? CmsStatusEnum::from((int) $data['status'])->desc() : '';
    }

    public function getStatusColorAttr(mixed $value = null, array $data = []): string
    {
        return CmsStatusEnum::from((int) ($data['status'] ?? CmsStatusEnum::HIDDEN->value))->color();
    }
}
