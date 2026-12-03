<?php

namespace app\common\enum\user;

use app\common\enum\EnumTrait;

/**
 * 用户登录 scene
 */
enum UserLoginSceneEnum: int
{
    use EnumTrait;

    case ACCOUNT_PASSWORD = 1;
    case MOBILE_CAPTCHA   = 2;
    case THIRD_LOGIN      = 3;

    /**
     * 场景描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::ACCOUNT_PASSWORD => '账号密码',
            self::MOBILE_CAPTCHA   => '手机验证码',
            self::THIRD_LOGIN      => '第三方登录',
        };
    }
}
