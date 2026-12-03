<?php

namespace app\adminapi\controller\admin;

use app\common\enum\admin\AdminMenuTypeEnum;
use app\common\validate\admin\AdminMenuValidate;
use app\BaseController;
use app\common\logic\admin\AdminMenuLogic;

/**
 * 系统菜单权限
 */
class MenuController extends BaseController
{
    /**
     * 字典选项：菜单类型
     */
    public function options()
    {
        return $this->success([
            'type' => AdminMenuTypeEnum::colorOptions(),
        ]);
    }

    /**
     * 获取菜单路由
     */
    public function route()
    {
        $result = AdminMenuLogic::getMenuByAdminId($this->request->adminId);

        return $this->success($result);
    }

    /**
     * 获取菜单列表
     */
    public function lists()
    {
        $params = (new AdminMenuValidate())->goCheck('lists');
        $result = (new AdminMenuLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 菜单详情
     */
    public function detail()
    {
        $params = (new AdminMenuValidate())->goCheck('detail');

        return $this->success(AdminMenuLogic::detail($params));
    }

    /**
     * 添加菜单
     */
    public function add()
    {
        $params = (new AdminMenuValidate())->post()->goCheck('add');
        AdminMenuLogic::add($params);

        return $this->success([], '操作成功', 1);
    }

    /**
     * 编辑菜单
     */
    public function edit()
    {
        $params = (new AdminMenuValidate())->post()->goCheck('edit');
        AdminMenuLogic::edit($params);

        return $this->success([], '操作成功', 1);
    }

    /**
     * 删除菜单
     */
    public function delete()
    {
        $params = (new AdminMenuValidate())->post()->goCheck('delete');
        AdminMenuLogic::delete($params);

        return $this->success([], '操作成功', 1);
    }

    /**
     * 获取菜单数据
     */
    public function all()
    {
        $result = AdminMenuLogic::getAllData();

        return $this->success($result);
    }
}
