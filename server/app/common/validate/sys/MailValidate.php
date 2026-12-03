<?php

declare(strict_types=1);

namespace app\common\validate\sys;

use app\common\enum\sys\MailSceneEnum;

/**
 * 邮件验证
 */
class MailValidate extends \app\BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'email' => 'require|email',
        'scene' => 'require|in:' . MailSceneEnum::LOGIN->value . ',' . MailSceneEnum::BIND_EMAIL->value . ','
            . MailSceneEnum::CHANGE_EMAIL->value . ','
            . MailSceneEnum::FIND_PASSWORD->value,
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'email.require' => '请输入邮箱地址',
        'email.email'   => '邮箱格式不正确',
        'scene.require' => '缺少邮件场景',
        'scene.in'      => '邮件场景不正确',
    ];

    /**
     * 验证场景
     *
     * @var array
     */
    protected $scene = [
        'sendCode' => ['email', 'scene'],
        'test'     => ['email'],
    ];
}
