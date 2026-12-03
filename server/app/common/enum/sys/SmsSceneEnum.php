<?php

declare(strict_types=1);

namespace app\common\enum\sys;

use app\common\enum\EnumTrait;

/**
 * 短信业务场景.
 *
 * value 是前端传的场景码（历史沿用的一套字母码，PC/手机端 SMSEnum 已按它传），
 * 模板 ID 在后台上按场景分别配置，换模板不用改代码。
 */
enum SmsSceneEnum: string
{
    use EnumTrait;

    /** 登录验证码 */
    case LOGIN = 'YZMDL';

    /** 绑定手机号 */
    case BIND_MOBILE = 'BDSJHM';

    /** 更换手机号 */
    case CHANGE_MOBILE = 'BGSJHM';

    /** 找回密码 */
    case FIND_PASSWORD = 'ZHDLMM';

    /** 通用测试（后台点「发送测试」用） */
    case TEST = 'TEST';

    /**
     * 场景描述
     */
    public function desc(): string
    {
        return match ($this) {
            self::LOGIN         => '登录验证码',
            self::BIND_MOBILE   => '绑定手机号',
            self::CHANGE_MOBILE => '更换手机号',
            self::FIND_PASSWORD => '找回密码',
            self::TEST          => '测试发送',
        };
    }

    /**
     * 是否需要校验验证码（测试场景只发不校验）
     */
    public function needVerify(): bool
    {
        return self::TEST !== $this;
    }
}
