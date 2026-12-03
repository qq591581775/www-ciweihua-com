<?php

namespace app\adminapi\controller\user;

use app\common\enum\StatusEnum;
use app\common\logic\user\UserGroupLogic;
use app\common\validate\user\UserGroupValidate;

/**
 * 用户分组控制器
 */
class GroupController extends \app\BaseController
{
    /**
     * 字典选项：状态（含三端统一配色档位）
     */
    public function options()
    {
        return $this->success([
            'status' => StatusEnum::colorOptions(),
        ]);
    }

    /**
     * 分组汇总
     */
    public function stat()
    {
        return $this->success(UserGroupLogic::stat(), '');
    }

    /**
     * 分组列表
     */
    public function lists()
    {
        $params = (new UserGroupValidate())->goCheck('lists');
        $result = (new UserGroupLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 分组详情
     */
    public function detail()
    {
        $params = (new UserGroupValidate())->goCheck('detail');
        $result = UserGroupLogic::detail($params);

        return $this->success($result, '');
    }

    /**
     * 新增分组
     */
    public function add()
    {
        $params = (new UserGroupValidate())->post()->goCheck('add');
        $result = UserGroupLogic::add($params);

        return $this->success($result, '添加成功', 1);
    }

    /**
     * 编辑分组
     */
    public function edit()
    {
        $params = (new UserGroupValidate())->post()->goCheck('edit');
        UserGroupLogic::edit($params);

        return $this->success([], '编辑成功', 1);
    }

    /**
     * 删除分组
     */
    public function delete()
    {
        $params = (new UserGroupValidate())->post()->goCheck('delete');
        UserGroupLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }

    /**
     * 更新分组字段（名称、排序、状态、备注）
     */
    public function update()
    {
        $params = (new UserGroupValidate())->post()->goCheck('update');
        (new UserGroupLogic())->update($params);

        return $this->success([], '更新成功', 1);
    }

    /**
     * 全部分组（用户列表的分组筛选与行内下拉用，含停用项）
     */
    public function all()
    {
        return $this->success(UserGroupLogic::all(), '');
    }
}
