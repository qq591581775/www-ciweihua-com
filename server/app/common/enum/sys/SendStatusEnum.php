<?php

declare(strict_types=1);

namespace app\common\enum\sys;

use app\common\enum\EnumTrait;

/**
 * 发送结果状态.
 *
 * sys_sms_log.status 与 sys_mail_log.status 取值完全相同，共用这一套；
 * 与通用的 StatusEnum（启用/停用）语义不同，不要混用。
 */
enum SendStatusEnum: int
{
    use EnumTrait;

    /** 发送成功 */
    case SUCCESS = 1;

    /** 发送失败 */
    case FAILURE = 0;

    /**
     * 状态描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::SUCCESS => '成功',
            self::FAILURE => '失败',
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
            self::SUCCESS => 'success',
            self::FAILURE => 'error',
        };
    }

    /**
     * 状态选项（[{value,label,color}]）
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
