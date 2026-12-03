<?php

declare(strict_types=1);

namespace app\adminapi\controller\maint;

use app\BaseController;
use app\common\logic\maint\MaintCronTaskLogic;
use app\common\validate\maint\MaintCronTaskValidate;
use think\response\Json;

/**
 * 计划任务管理接口
 *
 * URL：/adminapi/maint.cronTask/<动作>
 */
class CronTaskController extends BaseController
{
    /**
     * 统计
     *
     * @return Json
     */
    public function stat(): Json
    {
        return $this->success(MaintCronTaskLogic::stat(), '');
    }

    /**
     * 列表
     *
     * @return Json
     */
    public function lists(): Json
    {
        $params = (new MaintCronTaskValidate())->goCheck('lists');

        return $this->success((new MaintCronTaskLogic())->lists($params));
    }

    /**
     * 详情
     *
     * @return Json
     */
    public function detail(): Json
    {
        $params = (new MaintCronTaskValidate())->goCheck('detail');

        return $this->success((new MaintCronTaskLogic())->detail($params));
    }

    /**
     * 新增
     *
     * @return Json
     */
    public function add(): Json
    {
        $params = (new MaintCronTaskValidate())->post()->goCheck('add');
        $id     = (new MaintCronTaskLogic())->add($params);

        return $this->success(['id' => $id], '添加成功', 1);
    }

    /**
     * 编辑
     *
     * @return Json
     */
    public function edit(): Json
    {
        $params = (new MaintCronTaskValidate())->post()->goCheck('edit');
        (new MaintCronTaskLogic())->edit($params);

        return $this->success([], '编辑成功', 1);
    }

    /**
     * 删除
     *
     * @return Json
     */
    public function delete(): Json
    {
        $params = (new MaintCronTaskValidate())->post()->goCheck('delete');
        (new MaintCronTaskLogic())->delete($params);

        return $this->success([], '删除成功', 1);
    }

    /**
     * 启停
     *
     * @return Json
     */
    public function update(): Json
    {
        $params = (new MaintCronTaskValidate())->post()->goCheck('update');
        (new MaintCronTaskLogic())->update($params);

        return $this->success([], '更新成功', 1);
    }

    /**
     * 立即执行
     *
     * @return Json
     */
    public function runNow(): Json
    {
        $params = (new MaintCronTaskValidate())->post()->goCheck('run');
        $result = (new MaintCronTaskLogic())->runNow($params);

        return $this->success($result, $result['status'] === 1 ? '执行成功' : '执行失败', 1);
    }

    /**
     * 执行日志
     *
     * @return Json
     */
    public function logs(): Json
    {
        $params = (new MaintCronTaskValidate())->goCheck('lists');

        return $this->success((new MaintCronTaskLogic())->logLists($params));
    }

    /**
     * 处理器选项
     *
     * @return Json
     */
    public function options(): Json
    {
        return $this->success((new MaintCronTaskLogic())->options());
    }
}
