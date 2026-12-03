<?php

namespace app\common\service\user\event;

/**
 * 用户登录事件.
 *
 * 核心登录/退出时派发，用于「登录成功之后要做点什么」这类扩展。
 * 监听方自行用 think 的事件系统登记，核心不感知具体监听器。
 */
class UserLoginEvent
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
