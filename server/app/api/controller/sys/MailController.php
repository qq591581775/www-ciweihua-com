<?php

declare(strict_types=1);

namespace app\api\controller\sys;

use app\BaseController;
use app\common\logic\sys\SysMailLogic;
use app\common\validate\sys\MailValidate;

/**
 * 邮件（前台发验证码）
 *
 * sendCode 在路由免登录组：绑定邮箱时用户可能还没登录。
 */
class MailController extends BaseController
{
    protected array $noNeedLogin = ['sendCode'];
    /**
     * 发送验证码
     */
    public function sendCode()
    {
        $params = (new MailValidate())->post()->goCheck('sendCode');
        $result = SysMailLogic::sendCode($params);

        return $this->success($result, '验证码已发送', 1);
    }
}
