<?php

declare(strict_types=1);

namespace app\common\enum\cms;

use app\common\enum\EnumTrait;

/**
 * 内容栏目类型（cms_category.type）
 *
 * 单页、外链、协议不另建表：栏目本身就是前台的导航节点，类型只决定点开之后是
 * 「进文章列表」「读自己的 content」还是「跳外部地址」。产品 / 服务 / 活动 / 案例
 * 仍是文章栏目，只是前台用不同的列表与详情模板呈现。
 *
 * 取值使用英文短词，既方便前端传参，也比数字更容易从数据库里直接看懂。
 */
enum CmsCategoryTypeEnum: string
{
    use EnumTrait;

    case NORMAL     = 'normal';
    case SINGLE     = 'single';
    case EXTERNAL   = 'external';
    case PRODUCT    = 'product';
    case SERVICE    = 'service';
    case ACTIVITY   = 'activity';
    case CASE       = 'case';
    case AGREEMENT  = 'agreement';
    // 导航/建站类站点的栏目类型：站点条目、内容页面、视频教程、纯导航链接
    case SITE       = 'site';
    case PAGE       = 'page';
    case VIDEO      = 'video';
    case LINK       = 'link';

    /**
     * 归一为枚举
     *
     * 只接受英文取值，不再兼容旧数字 1..8。
     *
     * @param mixed $value
     * @return self|null
     */
    public static function fromValue(mixed $value): ?self
    {
        $raw = strtolower(trim((string) $value));

        return '' === $raw ? null : self::tryFrom($raw);
    }

    /**
     * 类型描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::NORMAL    => '普通栏目',
            self::SINGLE    => '单页栏目',
            self::EXTERNAL  => '外部链接',
            self::PRODUCT   => '产品栏目',
            self::SERVICE   => '服务栏目',
            self::ACTIVITY  => '活动栏目',
            self::CASE      => '案例栏目',
            self::AGREEMENT => '协议页面',
            self::SITE      => '站点条目',
            self::PAGE      => '内容页面',
            self::VIDEO     => '视频栏目',
            self::LINK      => '导航链接',
        };
    }

    /**
     * 三端统一配色档位，取值固定为 success/info/primary/warning/error
     *
     * @return string
     */
    public function color(): string
    {
        return match ($this) {
            self::NORMAL    => 'primary',
            self::SINGLE    => 'success',
            self::EXTERNAL  => 'warning',
            self::PRODUCT   => 'warning',
            self::SERVICE   => 'info',
            self::ACTIVITY  => 'error',
            self::CASE      => 'success',
            self::AGREEMENT => 'info',
            self::SITE      => 'primary',
            self::PAGE      => 'success',
            self::VIDEO     => 'warning',
            self::LINK      => 'info',
        };
    }

    /**
     * 是否走文章列表
     *
     * @return bool
     */
    public function isArticleChannel(): bool
    {
        return in_array($this, [
            self::NORMAL, self::PRODUCT, self::SERVICE, self::ACTIVITY, self::CASE,
            self::SITE, self::PAGE, self::VIDEO,
        ], true);
    }

    /**
     * 是否使用栏目自身的 content
     *
     * @return bool
     */
    public function hasOwnContent(): bool
    {
        return in_array($this, [self::SINGLE, self::AGREEMENT, self::PAGE], true);
    }

    /**
     * 选项（[{value,label,color}]），按常用程度排列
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
