<?php

namespace app\adminapi\controller\sys;

use app\BaseController;
use app\common\logic\sys\SysConfigLogic;
use app\common\validate\sys\SysConfigValidate;

/**
 * 配置控制器
 */
class ConfigController extends BaseController
{
    /**
     * 免登录动作
     *
     * 登录页要用的字典，不读 adminInfo。
     *
     * @var array
     */
    protected array $noNeedLogin = ['dict'];

    /**
     * 根据类型获取字典数据
     */
    public function dict()
    {
        $type = $this->request->get('type', '');
        $data = SysConfigLogic::getDictByType($type);

        return $this->success($data);
    }

    /**
     * 获取网站设置（原 WebSettingController::getConfig）.
     */
    public function website()
    {
        $result = SysConfigLogic::getWebsiteConfig();

        return $this->success($result);
    }

    /**
     * 设置网站设置（原 WebSettingController::setConfig）.
     */
    public function setWebsite()
    {
        $params = (new SysConfigValidate())->post()->goCheck('website');
        SysConfigLogic::setWebsiteConfig($params);

        return $this->success([], '设置成功', 1);
    }
}
