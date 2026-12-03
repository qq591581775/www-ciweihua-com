<?php

declare(strict_types=1);

namespace app\common\enum\sys;

use app\common\enum\EnumTrait;

/**
 * 邮件发送通道.
 *
 * sys_mail_log.driver 与 sys_config 里 mail.driver 取值相同，共用这一套；
 * 描述文案在后台配置页是下拉项、在日志页是通道名，两处同源。
 */
enum SysMailDriverEnum: string
{
    use EnumTrait;

    /** 调试通道：不真实投递，内容写日志 */
    case LOG = 'log';

    /** SMTP 服务器投递 */
    case SMTP = 'smtp';

    /**
     * 通道描述（后台配置页的下拉与日志列表同源）
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::LOG  => '调试通道（不真实投递，内容写日志）',
            self::SMTP => 'SMTP 服务器',
        };
    }

    /**
     * 是否为已知通道
     *
     * @param string $value
     * @return bool
     */
    public static function known(string $value): bool
    {
        return null !== self::tryFrom($value);
    }
}
