<?php

namespace app\adminapi\controller\admin;

use app\common\enum\StatusEnum;
use app\common\validate\admin\AdminValidate;
use app\BaseController;
use app\common\logic\admin\AdminLogic;

/**
 * 管理员控制器
 */
class AdminController extends BaseController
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
     * 查看管理员列表
     *
     * 方法名 index 与菜单权限地址 admin.admin/index 一致，前端视图为 views/admin/admin/index.vue，
     * 这样「控制器段 = 视图目录名、方法 = 页面」，两侧都不再需要额外映射。
     */
    public function index()
    {
        $params = (new AdminValidate())->goCheck('index');
        $result = (new AdminLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 添加管理员
     */
    public function add()
    {
        $params = (new AdminValidate())->post()->goCheck('add');
        AdminLogic::add($params);

        return $this->success([], '操作成功', 1);
    }

    /**
     * 编辑管理员
     */
    public function edit()
    {
        $params = (new AdminValidate())->post()->goCheck('edit');
        AdminLogic::edit($params);

        return $this->success([], '操作成功', 1);
    }

    /**
     * 删除管理员
     */
    public function delete()
    {
        $params = (new AdminValidate())->post()->goCheck('delete');
        AdminLogic::delete($params);

        return $this->success([], '操作成功', 1);
    }

    /**
     * 查看管理员详情
     */
    public function detail()
    {
        $params = (new AdminValidate())->goCheck('detail');
        $result = AdminLogic::detail($params);

        return $this->success($result);
    }

    /**
     * 获取当前管理员信息
     */
    public function mySelf()
    {
        $result = AdminLogic::detail(['id' => $this->request->adminId], 'auth');

        return $this->success($result);
    }

    /**
     * 编辑超级管理员信息
     */
    public function editSelf()
    {
        $params = (new AdminValidate())->post()->goCheck('editSelf', ['admin_id' => $this->request->adminId]);
        $result = AdminLogic::editSelf($params);

        return $this->success([], '操作成功', 1);
    }
}
