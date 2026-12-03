<?php

namespace app\adminapi\controller\user;

use app\BaseController;
use app\common\logic\sys\SysConfigLogic;
use app\common\validate\sys\SysConfigValidate;

/**
 * 用户配置控制器
 *
 * 只处理后台「用户配置」页的读取与提交，后续用户配置字段的独立校验
 * 也放在这里，不再混进系统配置控制器。
 */
class ConfigController extends BaseController
{
    /**
     * 获取用户配置（注册、登录与默认头像）
     */
    public function user()
    {
        return $this->success(SysConfigLogic::getUserConfig());
    }

    /**
     * 设置用户配置（只写请求里出现的键）
     */
    public function setUser()
    {
        $params = (new SysConfigValidate())->post()->goCheck('user');
        SysConfigLogic::setUserConfig($params);

        return $this->success([], '设置成功', 1);
    }
}
