<?php

declare(strict_types=1);

namespace app\common\enum;

/**
 * 枚举通用辅助 Trait
 * 使用此 Trait 的枚举必须实现 desc(): string 方法。
 * 提供 options()、values() 两个常用方法。
 */
trait EnumTrait
{
    /**
     * 强制要求枚举提供 desc() 方法，确保描述可获取。
     */
    abstract public function desc(): string;

    public function text(): string
    {
        return $this->desc();
    }

    /**
     * 获取所有选项（value => desc 映射），用于下拉框或 API 响应。
     *
     * @return array<int|string, string>
     */
    public static function options(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(fn ($case) => $case->desc(), self::cases())
        );
    }

    /**
     * 获取所有原始值列表（仅限 Backed Enum）。
     *
     * @return array<int|string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
