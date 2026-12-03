<?php

declare(strict_types=1);

namespace app\common\enum\user;

use app\common\enum\EnumTrait;

/**
 * 实名认证审核状态（user_identity.status）
 *
 * 用户在网页端 / 手机端提交后一律落「待审核」，只有后台审核动作能把它推成通过或驳回；
 * 已通过的记录用户端不能再改，要改只能后台先退回待审核。
 */
enum UserIdentityStatusEnum: int
{
    use EnumTrait;

    case PENDING  = 0;
    case VERIFIED = 1;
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
            self::VERIFIED => '已认证',
            self::REJECTED => '已驳回',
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
            self::PENDING  => 'warning',
            self::VERIFIED => 'success',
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
