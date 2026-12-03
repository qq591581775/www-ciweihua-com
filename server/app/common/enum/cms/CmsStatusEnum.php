<?php

declare(strict_types=1);

namespace app\common\enum\cms;

use app\common\enum\EnumTrait;

/**
 * 内容显示状态（cms_category.status / cms_article.status）
 *
 * 与通用的 StatusEnum 分开建：那一套文案是「启用/禁用」，讲的是账号与开关；
 * 内容这里讲的是「前台可见与否」，隐藏一篇文章不该读成禁用一篇文章。
 */
enum CmsStatusEnum: int
{
    use EnumTrait;

    case SHOW    = 1;
    case HIDDEN  = 0;

    /**
     * 状态描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::SHOW   => '显示',
            self::HIDDEN => '隐藏',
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
            self::SHOW   => 'success',
            self::HIDDEN => 'info',
        };
    }

    /**
     * 状态选项（[{value,label,color}]），显示在前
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
