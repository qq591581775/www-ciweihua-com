<?php

declare(strict_types=1);

namespace app\common\enum\sys;

use app\common\enum\EnumTrait;

/**
 * 短信发送通道.
 *
 * sys_sms_log.driver 与 sys_config 里 sms.default 取值相同，共用这一套；
 * 描述文案在后台配置页是下拉项、在日志页是通道名，两处同源。
 */
enum SysSmsDriverEnum: string
{
    use EnumTrait;

    /** 调试通道：不真实发送，验证码写日志 */
    case LOG = 'log';

    /** 阿里云短信 */
    case ALIYUN = 'aliyun';

    /** 腾讯云短信 */
    case TENCENT = 'tencent';

    /**
     * 通道描述（后台配置页的下拉与日志列表同源）
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::LOG     => '调试通道（不真实发送，验证码写日志）',
            self::ALIYUN  => '阿里云短信',
            self::TENCENT => '腾讯云短信',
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
