<?php

namespace app\adminapi\controller\admin;

use app\BaseController;
use app\common\enum\admin\AdminTokenStatusEnum;
use app\common\enum\TerminalEnum;
use app\common\logic\admin\AdminTokenLogic;
use app\common\validate\admin\AdminTokenValidate;

/**
 * 管理员登录令牌
 */
class TokenController extends BaseController
{
    /**
     * 字典选项：终端与状态（含三端统一配色档位）
     */
    public function options()
    {
        return $this->success([
            'terminal' => TerminalEnum::colorOptions(),
            'status'   => AdminTokenStatusEnum::colorOptions(),
        ]);
    }

    /**
     * 查看令牌列表
     */
    public function lists()
    {
        $params = (new AdminTokenValidate())->goCheck('lists');
        $result = (new AdminTokenLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 查看令牌详情
     */
    public function detail()
    {
        $params = (new AdminTokenValidate())->goCheck('detail');
        $result = AdminTokenLogic::detail($params);

        return $this->success($result);
    }

    /**
     * 删除令牌
     */
    public function delete()
    {
        $params = (new AdminTokenValidate())->post()->goCheck('delete');
        AdminTokenLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }
}
