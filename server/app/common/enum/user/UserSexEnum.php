<?php

declare(strict_types=1);

namespace app\common\enum\user;

use app\common\enum\EnumTrait;

/**
 * 性别（user_identity.sex）
 *
 * 正常由身份证号第 17 位（15 位号取第 15 位）的奇偶推出，只有识别错了才在后台审核时改判。
 */
enum UserSexEnum: int
{
    use EnumTrait;

    case OTHER = 0;
    case MEN   = 1;
    case WOMAN = 2;

    /**
     * 性别描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::OTHER => '未知',
            self::MEN   => '男',
            self::WOMAN => '女',
        };
    }

    /**
     * 三端统一配色档位，口径与 UserIdentityStatusEnum::color() 一致：只给语义档位不给色值
     *
     * @return string
     */
    public function color(): string
    {
        return match ($this) {
            self::MEN   => 'primary',
            self::WOMAN => 'error',
            self::OTHER => 'info',
        };
    }

    /**
     * 选项（[{value,label,color}]）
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
