<?php

declare(strict_types=1);

namespace app\common\validate\sys;

use app\common\enum\sys\SmsSceneEnum;

/**
 * 短信验证
 */
class SmsValidate extends \app\BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'mobile' => 'require|mobile',
        'scene'  => 'require|in:' . SmsSceneEnum::LOGIN->value . ',' . SmsSceneEnum::BIND_MOBILE->value . ','
            . SmsSceneEnum::CHANGE_MOBILE->value . ',' . SmsSceneEnum::FIND_PASSWORD->value,
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'mobile.require' => '请输入手机号',
        'mobile.mobile'  => '手机号格式不正确',
        'scene.require'  => '缺少短信场景',
        'scene.in'       => '短信场景不正确',
    ];

    /**
     * 验证场景
     *
     * @var array
     */
    protected $scene = [
        // 前台发验证码
        'sendCode' => ['mobile', 'scene'],
        // 后台发测试短信
        'test'     => ['mobile'],
    ];
}
