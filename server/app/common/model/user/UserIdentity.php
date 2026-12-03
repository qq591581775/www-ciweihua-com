<?php

declare(strict_types=1);

namespace app\common\model\user;

use app\common\enum\user\UserIdentityStatusEnum;
use app\common\enum\user\UserSexEnum;
use app\common\logic\sys\SysFileLogic;

/**
 * 用户实名认证模型
 *
 * 一个用户一行：提交时按 user_id 存在则更新，不存在则新建，审核历史不留多版本。
 * 性别与生日不接收用户端提交，一律由身份证号现算；民族与证件住址、签发机关这些
 * 卡面上才有、编码里推不出来的栏位由后台审核时补录。
 *
 * @property int         $id              主键
 * @property int         $user_id         用户ID
 * @property string      $name            真实姓名
 * @property string      $id_card         身份证号
 * @property int         $sex             性别: [0=未知 1=男 2=女]
 * @property null|string $birthday        生日
 * @property string      $nation          民族
 * @property string      $address         证件住址
 * @property string      $province        证件省份
 * @property string      $city            证件城市
 * @property string      $district        证件区县
 * @property string      $issue_authority 签发机关
 * @property string      $valid_period    有效期限
 * @property string      $front_image     身份证正面
 * @property string      $back_image      身份证反面
 * @property string      $face_image      人脸识别图片
 * @property int         $status          审核状态: [0=待审核 1=已认证 2=已驳回]
 * @property string      $reject_reason   驳回原因
 * @property string      $create_time     创建时间
 * @property string      $update_time     更新时间
 */
class UserIdentity extends \app\BaseModel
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
     * 获取审核状态描述
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     *
     * @return string
     */
    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return isset($data['status']) ? UserIdentityStatusEnum::from((int) $data['status'])->desc() : '';
    }

    /**
     * 获取审核状态配色档位
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     *
     * @return string
     */
    public function getStatusColorAttr(mixed $value = null, array $data = []): string
    {
        return UserIdentityStatusEnum::from((int) ($data['status'] ?? 0))->color();
    }

    /**
     * 获取性别描述
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     *
     * @return string
     */
    public function getSexDescAttr(mixed $value = null, array $data = []): string
    {
        return isset($data['sex']) ? UserSexEnum::from((int) $data['sex'])->desc() : '';
    }

    /**
     * 获取性别配色档位
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     *
     * @return string
     */
    public function getSexColorAttr(mixed $value = null, array $data = []): string
    {
        return UserSexEnum::from((int) ($data['sex'] ?? 0))->color();
    }

    /**
     * 获取所在地区（省 市 区 顺序拼接，空段跳过）
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     *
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
     * 获取身份证正面完整地址
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     *
     * @return string
     */
    public function getFrontImageDescAttr(mixed $value = null, array $data = []): string
    {
        return SysFileLogic::getFileUrl((string) ($data['front_image'] ?? ''));
    }

    /**
     * 获取身份证反面完整地址
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     *
     * @return string
     */
    public function getBackImageDescAttr(mixed $value = null, array $data = []): string
    {
        return SysFileLogic::getFileUrl((string) ($data['back_image'] ?? ''));
    }

    /**
     * 获取人脸识别图完整地址
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     *
     * @return string
     */
    public function getFaceImageDescAttr(mixed $value = null, array $data = []): string
    {
        return SysFileLogic::getFileUrl((string) ($data['face_image'] ?? ''));
    }
}
