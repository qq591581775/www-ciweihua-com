<?php

declare(strict_types=1);

namespace app\common\model\user;

use app\common\enum\TerminalEnum;
use app\common\enum\user\UserTokenStatusEnum;

/**
 * 用户登录token信息
 *
 * @property int         $id          id
 * @property int         $user_id     用户id
 * @property string      $terminal    终端：TerminalEnum 的英文值
 * @property string      $browser     浏览器/客户端标识（登录时按 User-Agent 解析）
 * @property string      $token       令牌
 * @property string      $update_time
 * @property string|null $expire_time 到期时间
 */
class UserToken extends \app\BaseModel
{
    /**
     * 多对一：所属用户
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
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
        return UserTokenStatusEnum::fromAlive(self::alive($data))->value;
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
        return UserTokenStatusEnum::fromAlive(self::alive($data))->desc();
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
        return UserTokenStatusEnum::fromAlive(self::alive($data))->color();
    }

    private static function alive(array $data): bool
    {
        return (strtotime((string) ($data['expire_time'] ?? '')) ?: 0) > time();
    }
}
