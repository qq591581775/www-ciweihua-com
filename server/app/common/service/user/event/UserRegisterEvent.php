<?php

namespace app\common\service\user\event;

/**
 * 用户注册事件.
 *
 * 核心注册流程派发，理由同 {@see UserLoginEvent}。
 */
class UserRegisterEvent
{
    /** 用户ID */
    public int $userId;

    /** 注册终端（TerminalEnum 的英文值） */
    public string $terminal;

    /** 扩展数据 */
    public array $extra;

    public function __construct(int $userId, string $terminal, array $extra = [])
    {
        $this->userId  = $userId;
        $this->terminal = $terminal;
        $this->extra   = $extra;
    }
}
