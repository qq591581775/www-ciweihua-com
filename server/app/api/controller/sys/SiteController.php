<?php

declare(strict_types=1);

namespace app\api\controller\sys;

use app\BaseController;
use app\common\logic\sys\SiteConfigLogic;
use think\response\Json;

/**
 * 站点配置
 */
class SiteController extends BaseController
{
    protected array $noNeedLogin = ['config', 'policy'];

    /**
     * 全站配置
     */
    public function config(): Json
    {
        return $this->success(SiteConfigLogic::getConfig());
    }

    /**
     * 政策协议
     */
    public function policy(): Json
    {
        $type = $this->request->get('type/s', '');

        return $this->success(SiteConfigLogic::getPolicy($type));
    }
}
