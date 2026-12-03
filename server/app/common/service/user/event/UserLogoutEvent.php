<?php

namespace app\common\service\user\event;

/**
 * 用户退出登录事件.
 *
 * 留核心的理由同 {@see UserLoginEvent}：派发方有核心与插件多处，监听方自己登记。
 */
class UserLogoutEvent
{
    /** 用户ID */
    public int $userId;

    /** 终端（TerminalEnum 的英文值） */
    public string $terminal;

    /** 扩展数据 */
    public array $extra;

    public function __construct(int $userId, int|string $terminal, array $extra = [])
    {
        $this->userId   = $userId;
        $this->terminal = (string) $terminal;
        $this->extra    = $extra;
    }
}
