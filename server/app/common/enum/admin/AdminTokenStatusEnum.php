<?php

declare(strict_types=1);

namespace app\common\enum\admin;

use app\common\enum\EnumTrait;

/**
 * 管理员登录令牌状态（admin_token 表无此列，由 expire_time 与当前时间比较派生）
 */
enum AdminTokenStatusEnum: int
{
    use EnumTrait;

    case VALID   = 1;
    case EXPIRED = 0;

    /**
     * 状态描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::VALID   => '有效',
            self::EXPIRED => '已过期',
        };
    }

    /**
     * 三端统一配色档位，取值固定为 success/info/primary/warning/error；
     *
     * 只给语义档位不给色值，各端自行映射到主题变量（后台有暗色主题，写死色值会失效）
     *
     * @return string
     */
    public function color(): string
    {
        return match ($this) {
            self::VALID   => 'success',
            self::EXPIRED => 'info',
        };
    }

    /**
     * 按是否仍在有效期内取状态
     *
     * @param bool $alive
     * @return self
     */
    public static function fromAlive(bool $alive): self
    {
        return $alive ? self::VALID : self::EXPIRED;
    }

    /**
     * 状态选项（[{value,label,color}]）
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
