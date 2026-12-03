<?php

declare(strict_types=1);

namespace app\common\enum\user;

use app\common\enum\EnumTrait;

/**
 * 是否默认收货地址（user_address.is_default）
 *
 * 一个用户多条地址，同一时刻只有一条是默认；下单时不指定地址就用这一条。
 */
enum UserAddressIsDefaultEnum: int
{
    use EnumTrait;

    case YES = 1;
    case NO  = 0;

    /**
     * 地址类型描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::YES => '默认地址',
            self::NO  => '普通地址',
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
            self::YES => 'success',
            self::NO  => 'info',
        };
    }

    /**
     * 选项（[{value,label,color}]），默认在前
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
