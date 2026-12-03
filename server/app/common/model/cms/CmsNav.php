<?php

declare(strict_types=1);

namespace app\common\model\cms;

use app\common\enum\cms\CmsStatusEnum;

/**
 * 站点导航模型
 *
 * @property int    $id          主键
 * @property string $position    位置: header=头部 footer=底部
 * @property int    $pid         父级ID，0=顶级
 * @property string $type        类型: link=链接 group=分组
 * @property string $name        名称
 * @property string $url         链接地址
 * @property string $icon        图标
 * @property string $target      打开方式: _self=当前窗口 _blank=新窗口
 * @property int    $sort        排序
 * @property int    $status      状态
 * @property string $create_time 创建时间
 * @property string $update_time 更新时间
 */
class CmsNav extends \app\BaseModel
{
    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return isset($data['status']) ? CmsStatusEnum::from((int) $data['status'])->desc() : '';
    }

    public function getStatusColorAttr(mixed $value = null, array $data = []): string
    {
        return CmsStatusEnum::from((int) ($data['status'] ?? CmsStatusEnum::HIDDEN->value))->color();
    }

    public function getPositionDescAttr(mixed $value = null, array $data = []): string
    {
        return match ((string) ($data['position'] ?? '')) {
            'header' => '头部',
            'footer' => '底部',
            default  => '',
        };
    }

    public function getTypeDescAttr(mixed $value = null, array $data = []): string
    {
        return match ((string) ($data['type'] ?? '')) {
            'group' => '分组',
            default => '链接',
        };
    }
}
