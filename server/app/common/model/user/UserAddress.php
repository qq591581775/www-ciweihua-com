<?php

declare(strict_types=1);

namespace app\common\model\user;

use app\common\enum\user\UserAddressIsDefaultEnum;

/**
 * 用户收货地址模型
 *
 * @property int         $id          主键
 * @property int         $user_id     用户ID
 * @property string      $consignee   收货人姓名
 * @property string      $mobile      联系电话
 * @property string      $province    省份
 * @property string      $city        城市
 * @property string      $district    区县
 * @property string      $detail      详细地址
 * @property int         $is_default  是否默认地址: [1=是 0=否]
 * @property string      $create_time 创建时间
 * @property string      $update_time 更新时间
 */
class UserAddress extends \app\BaseModel
{

    /**
     * 所属用户
     *
     * @return \think\model\relation\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * 获取默认标记描述
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getIsDefaultDescAttr(mixed $value = null, array $data = []): string
    {
        return isset($data['is_default']) ? UserAddressIsDefaultEnum::from((int) $data['is_default'])->desc() : '';
    }

    /**
     * 获取默认标记配色档位
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getIsDefaultColorAttr(mixed $value = null, array $data = []): string
    {
        return UserAddressIsDefaultEnum::from((int) ($data['is_default'] ?? 0))->color();
    }

    /**
     * 获取所在地区（省 市 区 顺序拼接，空段跳过）
     *
     * 三端都显示这一串，拼一次即可，不在各端各写一份连接规则
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getRegionDescAttr(mixed $value = null, array $data = []): string
    {
        $parts = array_filter([
            (string) ($data['province'] ?? ''),
            (string) ($data['city'] ?? ''),
            (string) ($data['district'] ?? ''),
        ], fn (string $part): bool => '' !== $part);

        return implode(' ', $parts);
    }

    /**
     * 获取完整地址（所在地区 + 详细地址）
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getAddressDescAttr(mixed $value = null, array $data = []): string
    {
        return trim($this->getRegionDescAttr($value, $data) . ' ' . (string) ($data['detail'] ?? ''));
    }
}
