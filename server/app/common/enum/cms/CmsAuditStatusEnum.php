<?php

declare(strict_types=1);

namespace app\common\enum\cms;

use app\common\enum\EnumTrait;

/**
 * 内容评论审核状态（cms_comment.audit_status）
 *
 * 用户提交的评论一律落「待审核」，只有后台审核动作能推成通过或驳回；
 * 已驳回的行不删——留一行带驳回意见的记录，才看得出同一个人反复发过什么。
 */
enum CmsAuditStatusEnum: int
{
    use EnumTrait;

    case PENDING  = 0;
    case PASSED   = 1;
    case REJECTED = 2;

    /**
     * 状态描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::PENDING  => '待审核',
            self::PASSED   => '已通过',
            self::REJECTED => '已驳回',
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
            self::PENDING  => 'warning',
            self::PASSED   => 'success',
            self::REJECTED => 'error',
        };
    }

    /**
     * 选项（[{value,label,color}]），按审核流程顺序排列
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
