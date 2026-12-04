<?php

declare(strict_types=1);

namespace app\adminapi\controller\maint;

use app\BaseController;
use app\common\logic\maint\MaintCronLogic;
use app\common\validate\maint\MaintCronValidate;
use think\response\Json;

/**
 * 计划任务管理接口
 *
 * URL：/adminapi/maint.cron/<动作>
 */
class CronController extends BaseController
{
    /**
     * 统计
     *
     * @return Json
     */
    public function stat(): Json
    {
        return $this->success(MaintCronLogic::stat(), '');
    }

    /**
     * 列表
     *
     * @return Json
     */
    public function lists(): Json
    {
        $params = (new MaintCronValidate())->goCheck('lists');

        return $this->success((new MaintCronLogic())->lists($params));
    }

    /**
     * 详情
     *
     * @return Json
     */
    public function detail(): Json
    {
        $params = (new MaintCronValidate())->goCheck('detail');

        return $this->success((new MaintCronLogic())->detail($params));
    }

    /**
     * 新增
     *
     * @return Json
     */
    public function add(): Json
    {
        $params = (new MaintCronValidate())->post()->goCheck('add');
        $id     = (new MaintCronLogic())->add($params);

        return $this->success(['id' => $id], '添加成功', 1);
    }

    /**
     * 编辑
     *
     * @return Json
     */
    public function edit(): Json
    {
        $params = (new MaintCronValidate())->post()->goCheck('edit');
        (new MaintCronLogic())->edit($params);

        return $this->success([], '编辑成功', 1);
    }

    /**
     * 删除
     *
     * @return Json
     */
    public function delete(): Json
    {
        $params = (new MaintCronValidate())->post()->goCheck('delete');
        (new MaintCronLogic())->delete($params);

        return $this->success([], '删除成功', 1);
    }

    /**
     * 启停
     *
     * @return Json
     */
    public function update(): Json
    {
        $params = (new MaintCronValidate())->post()->goCheck('update');
        (new MaintCronLogic())->update($params);

        return $this->success([], '更新成功', 1);
    }

    /**
     * 立即执行
     *
     * @return Json
     */
    public function runNow(): Json
    {
        $params = (new MaintCronValidate())->post()->goCheck('run');
        $result = (new MaintCronLogic())->runNow($params);

        return $this->success($result, $result['status'] === 1 ? '执行成功' : '执行失败', 1);
    }

    /**
     * 执行日志
     *
     * @return Json
     */
    public function logs(): Json
    {
        $params = (new MaintCronValidate())->goCheck('lists');

        return $this->success((new MaintCronLogic())->logLists($params));
    }

    /**
     * 处理器选项
     *
     * @return Json
     */
    public function options(): Json
    {
        return $this->success((new MaintCronLogic())->options());
    }
}
