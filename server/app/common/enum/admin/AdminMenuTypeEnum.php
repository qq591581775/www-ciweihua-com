<?php

declare(strict_types=1);

namespace app\common\enum\admin;

use app\common\enum\EnumTrait;

/**
 * 菜单类型（admin_menu.type 列：M 目录 / C 菜单 / A 按钮）
 */
enum AdminMenuTypeEnum: string
{
    use EnumTrait;

    case CATALOGUE = 'M';
    case MENU      = 'C';
    case BUTTON    = 'A';

    /**
     * 类型描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::CATALOGUE => '目录',
            self::MENU      => '菜单',
            self::BUTTON    => '按钮',
        };
    }

    /**
     * 三端统一配色档位，取值固定为 success/info/primary/warning/error；
     *
     * 只给语义档位不给色值，各端自行映射到主题变量（后台有暗色主题，写死色值会失效）。
     * 目录是容器=info、菜单是能点开的页=primary、按钮是权限点=warning
     *
     * @return string
     */
    public function color(): string
    {
        return match ($this) {
            self::CATALOGUE => 'info',
            self::MENU      => 'primary',
            self::BUTTON    => 'warning',
        };
    }

    /**
     * 类型选项（含配色档位），供后台列表标签与下拉使用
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
