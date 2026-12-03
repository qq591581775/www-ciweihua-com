<?php

declare(strict_types=1);

namespace app\api\controller\user;

use app\BaseController;
use app\common\enum\user\UserLogTypeEnum;
use app\common\enum\TerminalEnum;
use app\common\logic\user\UserLogLogic;

/**
 * 我的用户日志（注册 / 登录 / 退出事件，仅本人可见，只读）
 */
class LogController extends BaseController
{
    /**
     * 字典选项：事件类型与终端（含三端统一配色档位），供日志页筛选使用
     */
    public function options()
    {
        return $this->success([
            'type'     => UserLogTypeEnum::colorOptions(),
            'terminal' => TerminalEnum::colorOptions(true),
        ]);
    }

    /**
     * 我的日志列表（归属取自登录态，请求里传 user_id 不算数）
     */
    public function lists()
    {
        $result = (new UserLogLogic())->mine(
            (int) $this->request->userId,
            $this->request->get()
        );

        return $this->success($result);
    }
}
