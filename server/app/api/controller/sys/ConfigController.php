<?php

declare(strict_types=1);

namespace app\api\controller\sys;

use app\BaseController;
use app\common\logic\sys\SysConfigLogic;
use think\response\Json;

/**
 * 系统配置（站点配置 / 政策协议）
 */
class ConfigController extends BaseController
{
    /**
     * 免登录动作
     *
     * 站点底座：全站配置 / 政策协议，均不读登录态。
     *
     * @var array
     */
    protected array $noNeedLogin = ['config', 'policy'];

    /**
     * 全站配置
     */
    public function config(): Json
    {
        return $this->success(SysConfigLogic::getSiteConfig());
    }

    /**
     * 政策协议
     */
    public function policy(): Json
    {
        $type = $this->request->get('type/s', '');

        return $this->success(SysConfigLogic::getSitePolicy($type));
    }
}
