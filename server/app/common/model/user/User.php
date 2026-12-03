<?php

declare(strict_types=1);

namespace app\common\model\user;

use app\common\logic\sys\SysFileLogic;

/**
 * 用户模型
 *
 * @property int         $id          主键
 * @property string      $sn          编号
 * @property string      $username    用户名
 * @property string      $nickname    昵称
 * @property string      $avatar      头像
 * @property string      $password    用户密码
 * @property null|string $mobile
 * @property null|string $email
 * @property string      $terminal    注册终端（TerminalEnum 的英文值）
 * @property int         $status      状态 0=禁用 1=正常
 * @property string      $create_time 创建时间
 * @property string      $update_time 更新时间
 */
class User extends \app\BaseModel
{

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
        $avatar = !empty($data['avatar']) ? $data['avatar'] : config('default_image.user_avatar');

        return SysFileLogic::getFileUrl((string) $avatar);
    }

    /**
     * 生成用户编码：年月日 + 4位字母数字
     *
     * @return string
     */
    public function buildSn(): string
    {
        $pool = str_split('23456789ABCDEFGHJKMNPQRSTUVWXYZ');

        return build_sn(self::class, '', 'sn', 4, $pool, 'Ymd');
    }

    /**
     * 生成用户名
     *
     * @return string
     */
    public function buildUsername(): string
    {
        if (empty($this->sn)) {
            $this->sn = $this->buildSn();
        }
        $username = 'u' . strtolower($this->sn);
        // username 是唯一索引，生成前先查重，避免撞索引
        while (self::where('username', $username)->find()) {
            $this->sn = $this->buildSn();
            $username = 'u' . strtolower($this->sn);
        }

        return $username;
    }

    /**
     * 生成昵称
     *
     * @return string
     */
    public function buildNickname(): string
    {
        if (empty($this->sn)) {
            $this->sn = $this->buildSn();
        }
        $nickname = 'u' . strtolower($this->sn);
        while (self::where('nickname', $nickname)->find()) {
            $this->sn = $this->buildSn();
            $nickname = 'u' . strtolower($this->sn);
        }

        return $nickname;
    }
}
