<?php

declare(strict_types=1);

namespace app\common\enum\cms;

use app\common\enum\EnumTrait;

/**
 * 内容文章状态（cms_article.status）
 *
 * 栏目 / 标签 / 广告仍在用 CmsStatusEnum，只有文章多出「草稿」「定时发布」两态：
 * 草稿是后台尚未决定发布的稿子，定时发布是发布时间还没到的稿子，两者都不能进前台。
 */
enum CmsArticleStatusEnum: int
{
    use EnumTrait;

    case HIDDEN    = 0;
    case PUBLISHED = 1;
    case DRAFT     = 2;
    case SCHEDULED = 3;

    /**
     * 状态描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::HIDDEN    => '已隐藏',
            self::PUBLISHED => '已发布',
            self::DRAFT     => '草稿',
            self::SCHEDULED => '定时发布',
        };
    }

    /**
     * 三端统一配色档位
     *
     * @return string
     */
    public function color(): string
    {
        return match ($this) {
            self::HIDDEN    => 'info',
            self::PUBLISHED => 'success',
            self::DRAFT     => 'warning',
            self::SCHEDULED => 'primary',
        };
    }

    /**
     * 状态选项（按业务阅读顺序：已发布 → 草稿 → 定时 → 隐藏）
     *
     * @return array
     */
    public static function colorOptions(): array
    {
        $cases = [self::PUBLISHED, self::DRAFT, self::SCHEDULED, self::HIDDEN];

        return array_map(fn (self $case) => [
            'value' => $case->value,
            'label' => $case->desc(),
            'color' => $case->color(),
        ], $cases);
    }

    /**
     * 是否允许进入前台的状态
     *
     * @return bool
     */
    public function isFrontVisible(): bool
    {
        return self::PUBLISHED === $this;
    }
}
