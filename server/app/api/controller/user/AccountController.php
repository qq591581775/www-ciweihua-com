<?php

declare(strict_types=1);

namespace app\api\controller\user;

use app\BaseController;
use app\common\logic\user\UserAccountLogic;
use app\common\validate\user\UserValidate;

/**
 * 账户（注册/登录/退出/密码）
 *
 * 哪些动作免登录由本类的 $noNeedLogin 声明，中间件按 BaseController::isExempt() 判断。
 * logout 不在免登录清单里：它要拿当前令牌去服务端失效。
 */
class AccountController extends BaseController
{
    protected array $noNeedLogin = [
        'register',
        'account',
        'resetPassword',
    ];
    /**
     * 注册账号
     */
    public function register()
    {
        $params = (new UserValidate())->post()->goCheck('register');
        (new UserAccountLogic())->register($params);

        return $this->success([], '注册成功', 1);
    }

    /**
     * 用户名/手机号/邮箱 + 密码登录、手机号验证码登录
     */
    public function account()
    {
        $params = (new UserValidate())->post()->goCheck('account');
        $result = (new UserAccountLogic())->login($params);

        return $this->success($result);
    }

    /**
     * 退出登录
     */
    public function logout()
    {
        (new UserAccountLogic())->logout($this->request->userInfo);

        return $this->success();
    }

    /**
     * 更新用户头像昵称
     *
     * id 传给验证器排除自己：微信授权回来的昵称常常就是当前昵称，
     * 不排除自己会被 checkNickname 判成「昵称已被使用」
     */
    public function updateUser()
    {
        $params = (new UserValidate())->post()->goCheck('updateUser', ['id' => $this->request->userId]);
        (new UserAccountLogic())->updateUser($params, $this->request->userId);

        return $this->success([], '操作成功', 1);
    }

    /**
     * 重置密码
     */
    public function resetPassword()
    {
        $params = (new UserValidate())->post()->goCheck('resetPassword');
        (new UserAccountLogic())->resetPassword($params);

        return $this->success([], '操作成功', 1);
    }
}
