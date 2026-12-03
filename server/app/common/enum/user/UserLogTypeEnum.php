<?php

namespace app\common\enum\user;

use app\common\enum\EnumTrait;

/**
 * 用户日志事件类型（user_log.type）
 */
enum UserLogTypeEnum: int
{
    use EnumTrait;

    case REGISTER = 1;
    case LOGIN    = 2;
    case LOGOUT   = 3;
    case RESET_PASSWORD = 4;

    /**
     * 事件描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::REGISTER       => '注册',
            self::LOGIN          => '登录',
            self::LOGOUT         => '退出',
            self::RESET_PASSWORD => '找回密码',
        };
    }

    /**
     * 三端统一配色档位，取值固定为 success/info/primary/warning/error；
     *
     * 只给语义档位不给色值，各端自行映射到主题变量（后台有暗色主题，写死色值会失效）。
     * 注册=success、登录=primary、退出=info、找回密码=warning
     *
     * @return string
     */
    public function color(): string
    {
        return match ($this) {
            self::REGISTER       => 'success',
            self::LOGIN          => 'primary',
            self::LOGOUT         => 'info',
            self::RESET_PASSWORD => 'warning',
        };
    }

    /**
     * 事件类型选项（含配色档位），供后台下拉与三端映射使用
     *
     * @return array
     */
    public static function colorOptions(): array
    {
        return array_map(fn (self $case) => [
            'value' => $case->value,
            'label' => $case->desc(),
            'color' => $case->color(),
        ], self::cases());
    }
}
