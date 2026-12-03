<?php

declare(strict_types=1);

namespace app\common\model\cms;

use app\common\enum\cms\CmsStatusEnum;

/**
 * 内容广告模型
 *
 * @property int         $id          主键
 * @property int         $position_id 广告位ID
 * @property string      $title       广告标题
 * @property string      $image       广告图片
 * @property string      $link_url    跳转链接
 * @property int         $sort        排序
 * @property string|null $start_time  开始时间
 * @property string|null $end_time    结束时间
 * @property int         $status      状态
 * @property string      $create_time 创建时间
 * @property string      $update_time 更新时间
 */
class CmsAd extends \app\BaseModel
{
    public function position()
    {
        return $this->belongsTo(CmsAdPosition::class, 'position_id', 'id');
    }

    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return isset($data['status']) ? CmsStatusEnum::from((int) $data['status'])->desc() : '';
    }

    public function getStatusColorAttr(mixed $value = null, array $data = []): string
    {
        return CmsStatusEnum::from((int) ($data['status'] ?? CmsStatusEnum::HIDDEN->value))->color();
    }
}
