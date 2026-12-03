<?php

declare(strict_types=1);

namespace app\common\model\user;

use app\common\enum\user\UserLogTypeEnum;
use app\common\enum\TerminalEnum;

/**
 * 用户日志（注册 / 登录 / 退出 / 找回密码事件）
 *
 * 用户名、昵称、SN 都是写入时的快照，用户改名或注销后日志仍可追溯。
 *
 * @property int    $id          主键
 * @property int    $user_id     用户ID
 * @property string $username    用户名（快照）
 * @property string $nickname    用户昵称（快照）
 * @property string $sn          用户SN（快照）
 * @property int    $type        事件类型：1注册 2登录 3退出 4找回密码
 * @property string $terminal    终端：TerminalEnum 的英文值
 * @property string $browser     浏览器/客户端标识
 * @property string $ip          操作IP
 * @property string $create_time 创建时间
 */
class UserLog extends \app\BaseModel
{
    /** 表里只有 create_time，没有 update_time */
    protected $updateTime = false;

    /**
     * 多对一：所属用户
     *
     * @return \think\model\relation\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * 事件类型描述
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getTypeDescAttr(mixed $value = null, array $data = []): string
    {
        return UserLogTypeEnum::tryFrom((int) ($data['type'] ?? 0))?->desc() ?? '';
    }

    /**
     * 事件类型配色档位
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getTypeColorAttr(mixed $value = null, array $data = []): string
    {
        return UserLogTypeEnum::tryFrom((int) ($data['type'] ?? 0))?->color() ?? 'info';
    }

    /**
     * 终端描述
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getTerminalDescAttr(mixed $value = null, array $data = []): string
    {
        return TerminalEnum::fromValue($data['terminal'] ?? null)?->label() ?? '';
    }

    /**
     * 终端配色档位
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getTerminalColorAttr(mixed $value = null, array $data = []): string
    {
        return TerminalEnum::fromValue($data['terminal'] ?? null)?->color() ?? 'info';
    }
}
