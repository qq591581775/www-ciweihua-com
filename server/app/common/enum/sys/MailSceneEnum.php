<?php

declare(strict_types=1);

namespace app\common\enum\sys;

use app\common\enum\EnumTrait;

/**
 * 邮件业务场景.
 *
 * 场景码与短信共用一套字母码（前端 SMSEnum 已经在传），
 * 只是缓存键与模板文案各自独立，互不影响。
 */
enum MailSceneEnum: string
{
    use EnumTrait;

    /** 登录验证码 */
    case LOGIN = 'YZMDL';

    /** 绑定邮箱 */
    case BIND_EMAIL = 'BDYX';

    /** 更换邮箱 */
    case CHANGE_EMAIL = 'GHSYX';

    /** 找回密码 */
    case FIND_PASSWORD = 'ZHDLMM';

    /** 测试发送 */
    case TEST = 'TEST';

    /**
     * 场景描述
     */
    public function desc(): string
    {
        return match ($this) {
            self::LOGIN         => '登录验证码',
            self::BIND_EMAIL    => '绑定邮箱',
            self::CHANGE_EMAIL  => '更换邮箱',
            self::FIND_PASSWORD => '找回密码',
            self::TEST          => '测试发送',
        };
    }
}
