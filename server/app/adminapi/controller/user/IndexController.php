<?php

namespace app\adminapi\controller\user;

use app\common\enum\StatusEnum;
use app\common\enum\TerminalEnum;
use app\common\validate\user\UserValidate;
use app\common\logic\user\UserLogic;

/**
 * 用户控制器
 */
class IndexController extends \app\BaseController
{
    /**
     * 字典选项：注册终端 / 状态（含三端统一配色档位）
     */
    public function options()
    {
        return $this->success([
            'terminal' => TerminalEnum::colorOptions(true),
            // 用户状态：与列表/详情里的 status_desc、status_color 同源，前端不再写死 1/0
            'status'  => StatusEnum::colorOptions(),
        ]);
    }

    /**
     * 用户列表
     */
    public function lists()
    {
        $params = (new UserValidate())->goCheck('lists');
        $result = (new UserLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 获取用户详情
     */
    public function detail()
    {
        $params = (new UserValidate())->goCheck('detail');
        $detail = (new UserLogic())->detail($params['id']);

        return $this->success($detail, '');
    }

    /**
     * 更新用户状态
     */
    public function update()
    {
        $params = (new UserValidate())->post()->goCheck('update');
        (new UserLogic())->update($params);

        return $this->success([], '更新成功', 1);
    }
}
