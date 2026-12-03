<?php

declare(strict_types=1);

namespace app\api\controller\sys;

use app\BaseController;
use app\common\logic\sys\SysSmsLogic;
use app\common\validate\sys\SmsValidate;

/**
 * 短信（前台发验证码）
 *
 * sendCode 在路由的免登录组里：找回密码、绑定手机号都还没登录。
 */
class SmsController extends BaseController
{
    protected array $noNeedLogin = ['sendCode'];
    /**
     * 发送验证码
     */
    public function sendCode()
    {
        $params = (new SmsValidate())->post()->goCheck('sendCode');
        $result = SysSmsLogic::sendCode($params);

        return $this->success($result, '验证码已发送', 1);
    }
}
