<?php

declare(strict_types=1);

namespace app\common\model\admin;

use app\BaseModel;
use app\common\enum\admin\AdminTokenStatusEnum;
use app\common\enum\TerminalEnum;

/**
 * 管理员登录令牌（表名 admin_token）
 *
 * @property int         $id          主键
 * @property int         $admin_id    用户id
 * @property string      $terminal    终端：TerminalEnum 的英文值
 * @property string      $token       令牌
 * @property string      $update_time 更新时间
 * @property string|null $expire_time 到期时间
 */
class AdminToken extends BaseModel
{
    /**
     * 多对一：所属管理员
     */
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id', 'id');
    }

    /**
     * 终端描述
     *
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getTerminalDescAttr(mixed $value = null, array $data = []): string
    {
        return TerminalEnum::fromValue($data['terminal'])?->label() ?? '';
    }

    /**
     * 终端配色档位
     *
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getTerminalColorAttr(mixed $value = null, array $data = []): string
    {
        return TerminalEnum::fromValue($data['terminal'])?->color() ?? 'info';
    }

    /**
     * 令牌是否仍在有效期内（无过期时间视为已过期）
     *
     * @param mixed $value
     * @param array $data
     * @return int
     */
    public function getIsValidAttr(mixed $value = null, array $data = []): int
    {
        return AdminTokenStatusEnum::fromAlive(self::alive($data))->value;
    }

    /**
     * 状态描述
     *
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return AdminTokenStatusEnum::fromAlive(self::alive($data))->desc();
    }

    /**
     * 状态配色档位
     *
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getStatusColorAttr(mixed $value = null, array $data = []): string
    {
        return AdminTokenStatusEnum::fromAlive(self::alive($data))->color();
    }

    private static function alive(array $data): bool
    {
        return (strtotime((string) ($data['expire_time'] ?? '')) ?: 0) > time();
    }
}
