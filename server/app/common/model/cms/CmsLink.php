<?php

declare(strict_types=1);

namespace app\common\model\cms;

use app\common\enum\cms\CmsStatusEnum;

/**
 * 内容友情链接模型
 *
 * @property int    $id          主键
 * @property string $name        站点名称
 * @property string $url         站点链接
 * @property string $logo        站点Logo
 * @property string $group_name  分组名称
 * @property string $description 站点描述
 * @property int    $sort        排序
 * @property int    $status      状态
 * @property string $create_time 创建时间
 * @property string $update_time 更新时间
 */
class CmsLink extends \app\BaseModel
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
