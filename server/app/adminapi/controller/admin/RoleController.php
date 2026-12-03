<?php

namespace app\adminapi\controller\admin;

use app\common\validate\admin\AdminRoleValidate;
use app\BaseController;
use app\common\logic\admin\AdminRoleLogic;

/**
 * 角色控制器
 */
class RoleController extends BaseController
{
    /**
     * 查看角色统计
     */
    public function stat()
    {
        $result = AdminRoleLogic::stat();

        return $this->success($result, '');
    }

    /**
     * 查看角色列表
     */
    public function lists()
    {
        $params = (new AdminRoleValidate())->goCheck('lists');
        $result = (new AdminRoleLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 添加权限
     */
    public function add()
    {
        $params = (new AdminRoleValidate())->post()->goCheck('add');
        AdminRoleLogic::add($params);

        return $this->success([], '添加成功', 1);
    }

    /**
     * 编辑角色
     */
    public function edit()
    {
        $params = (new AdminRoleValidate())->post()->goCheck('edit');
        AdminRoleLogic::edit($params);

        return $this->success([], '编辑成功', 1);
    }

    /**
     * 删除角色
     */
    public function delete()
    {
        $params = (new AdminRoleValidate())->post()->goCheck('del');
        AdminRoleLogic::delete($params['id']);

        return $this->success([], '删除成功', 1);
    }

    /**
     * 获取角色数据
     */
    public function all()
    {
        $result = AdminRoleLogic::getAllData();

        return $this->success($result);
    }
}
