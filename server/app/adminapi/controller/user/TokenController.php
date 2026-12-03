<?php

namespace app\adminapi\controller\user;

use app\BaseController;
use app\common\enum\TerminalEnum;
use app\common\enum\user\UserTokenStatusEnum;
use app\common\logic\user\UserTokenLogic;
use app\common\validate\user\UserTokenValidate;

/**
 * 用户登录令牌
 */
class TokenController extends BaseController
{
    /**
     * 字典选项：终端与状态（含三端统一配色档位）
     */
    public function options()
    {
        return $this->success([
            'terminal' => TerminalEnum::colorOptions(true),
            'status'   => UserTokenStatusEnum::colorOptions(),
        ]);
    }

    /**
     * 查看令牌列表
     */
    public function lists()
    {
        $params = (new UserTokenValidate())->goCheck('lists');
        $result = (new UserTokenLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 查看令牌详情
     */
    public function detail()
    {
        $params = (new UserTokenValidate())->goCheck('detail');
        $result = UserTokenLogic::detail($params);

        return $this->success($result);
    }

    /**
     * 删除令牌
     */
    public function delete()
    {
        $params = (new UserTokenValidate())->post()->goCheck('delete');
        UserTokenLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }
}
