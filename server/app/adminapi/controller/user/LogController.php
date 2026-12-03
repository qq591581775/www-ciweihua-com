<?php

declare(strict_types=1);

namespace app\adminapi\controller\user;

use app\BaseController;
use app\common\enum\user\UserLogTypeEnum;
use app\common\enum\TerminalEnum;
use app\common\logic\user\UserLogLogic;

/**
 * 用户日志（后台）
 */
class LogController extends BaseController
{
    /**
     * 字典选项：事件类型、终端（含配色档位）
     *
     * 页面筛选项与列表文案同源，改类型或终端不用再动前端
     */
    public function options()
    {
        return $this->success([
            'type'     => UserLogTypeEnum::colorOptions(),
            'terminal' => TerminalEnum::colorOptions(true),
        ]);
    }

    /**
     * 日志列表
     */
    public function lists()
    {
        $params = $this->request->get();
        $result = (new UserLogLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 日志详情
     */
    public function detail()
    {
        $params = $this->request->get();
        $result = (new UserLogLogic())->detail($params);

        return $this->success($result);
    }

    /**
     * 删除日志（支持单条与批量）
     */
    public function delete()
    {
        $params = ['id' => $this->request->post('id')];
        UserLogLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }

    /**
     * 清空日志
     */
    public function clear()
    {
        UserLogLogic::clear();

        return $this->success([], '已清空', 1);
    }
}
