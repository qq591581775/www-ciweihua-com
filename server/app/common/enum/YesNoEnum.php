<?php

declare(strict_types=1);

namespace app\common\enum;

/**
 * 是否
 */
enum YesNoEnum: int
{
    use EnumTrait;

    case YES = 1;
    case NO  = 0;

    /**
     * 是否描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::YES => '是',
            self::NO  => '否',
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
     * 选项（[{value,label,color}]），「是」在前
     *
     * @return array
     */
    public static function colorOptions(): array
    {
        return array_map(fn (self $case) => [
            'value' => $case->value,
            'label' => $case->desc(),
            'color' => $case->color(),
        ], [self::YES, self::NO]);
    }
}
