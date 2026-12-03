<?php

declare(strict_types=1);

namespace app\common\model\admin;

use app\BaseModel;
use app\common\enum\StatusEnum;
use app\common\enum\YesNoEnum;
use app\common\logic\sys\SysFileLogic;

/**
 * 管理员账号模型（表名 admin）
 *
 * @property int    $id          主键
 * @property string $nickname    昵称
 * @property string $avatar      用户头像
 * @property string $username    用户名
 * @property string $mobile      手机号
 * @property string $email       邮箱
 * @property string $password    密码
 * @property int    $status      状态：0-禁用；1-启用
 * @property string $create_time 创建时间
 * @property string $update_time 修改时间
 */
class Admin extends BaseModel
{
    /**
     * 关联角色id
     *
     * @param mixed $value
     * @param array $data
     *
     * @return array
     */
    public function getRoleIdAttr(mixed $value = null, array $data = []): array
    {
        return AdminRoleMap::where('admin_id', $data['id'])->column('role_id');
    }

    /**
     * 按登录标识判断字段：邮箱 / 手机号 / 用户名
     *
     * @param string $identity
     *
     * @return string
     */
    public function loginField(string $identity = ''): string
    {
        if (false !== filter_var($identity, FILTER_VALIDATE_EMAIL)) {
            return 'email';
        }
        if (1 === preg_match('/^1[3-9]\d{9}$/', $identity)) {
            return 'mobile';
        }

        return 'username';
    }

    /**
     * 是否超级管理员
     *
     * @param mixed $value
     * @param array $data
     *
     * @return int
     */
    public function getRootAttr(mixed $value = null, array $data = []): int
    {
        return is_super_admin((int) ($data['id'] ?? 0)) ? 1 : 0;
    }

    /**
     * 是否超级管理员描述
     *
     * @param mixed $value
     * @param array $data
     *
     * @return string
     */
    public function getRootDescAttr(mixed $value = null, array $data = []): string
    {
        return YesNoEnum::tryFrom(is_super_admin((int) ($data['id'] ?? 0)) ? 1 : 0)?->desc() ?? '';
    }

    /**
     * 状态配色档位（前端 el-tag 用，档位来自 StatusEnum）
     *
     * @param mixed $value
     * @param array $data
     *
     * @return string
     */
    public function getStatusColorAttr(mixed $value = null, array $data = []): string
    {
        return StatusEnum::tryFrom((int) ($data['status'] ?? 0))?->color() ?? 'info';
    }

    /**
     * 头像完整地址
     *
     * @param mixed $value
     * @param array $data
     *
     * @return string
     */
    public function getAvatarDescAttr(mixed $value = null, array $data = []): string
    {
        $avatar = !empty($data['avatar']) ? trim((string) $data['avatar'], '/') : config('admin.default_image_admin_avatar');

        return SysFileLogic::getFileUrl((string) $avatar);
    }
}
