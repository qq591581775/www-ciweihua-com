<?php

declare(strict_types=1);

namespace app\api\controller\user;

use app\BaseController;
use app\common\enum\user\UserTokenStatusEnum;
use app\common\enum\TerminalEnum;
use app\common\logic\user\UserTokenLogic;
use app\common\validate\user\UserTokenValidate;

/**
 * 我的登录设备（每台终端一条登录记录，仅本人可见）
 */
class TokenController extends BaseController
{
    /**
     * 字典选项：终端与状态（含三端统一配色档位），供设备页筛选使用
     */
    public function options()
    {
        return $this->success([
            'terminal' => TerminalEnum::colorOptions(true),
            'status'   => UserTokenStatusEnum::colorOptions(),
        ]);
    }

    /**
     * 我的登录设备列表（不返回令牌原文）
     */
    public function lists()
    {
        $result = (new UserTokenLogic())->mine(
            (int) $this->request->userId,
            (string) $this->request->header('token'),
            $this->request->get()
        );

        return $this->success($result);
    }

    /**
     * 下线我的某台设备
     */
    public function delete()
    {
        $params = (new UserTokenValidate())->post()->goCheck('delete');
        UserTokenLogic::removeOwn(
            (int) $this->request->userId,
            (int) $params['id'],
            (string) $this->request->header('token')
        );

        return $this->success([], '已下线', 1);
    }
}
