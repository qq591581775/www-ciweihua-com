<?php

declare(strict_types=1);

namespace app\api\controller\user;

use app\BaseController;
use app\common\logic\user\UserIdentityLogic;
use app\common\validate\user\UserIdentityValidate;

/**
 * 我的实名认证（归属一律取登录态里的 userId，请求里传 user_id 不算数）
 */
class IdentityController extends BaseController
{
    /**
     * 我的实名认证信息（未提交过返回空数组，前端按空态渲染表单）
     */
    public function info()
    {
        return $this->success(UserIdentityLogic::selfInfo((int) $this->request->userId));
    }

    /**
     * 提交/更新实名认证
     */
    public function set()
    {
        $params = (new UserIdentityValidate())->post()->goCheck('selfSet');
        UserIdentityLogic::setSelf((int) $this->request->userId, $params);

        return $this->success([], '提交成功，请等待审核', 1);
    }
}
