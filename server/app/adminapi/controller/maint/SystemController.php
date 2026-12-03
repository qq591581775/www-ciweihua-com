<?php

declare(strict_types=1);

namespace app\adminapi\controller\maint;

use app\BaseController;
use app\common\logic\maint\MaintSystemLogic;
use think\response\Json;

/**
 * 系统信息接口
 *
 * URL：/adminapi/maint.system/info
 */
class SystemController extends BaseController
{
    /**
     * 系统信息（GET）
     *
     * @return Json
     */
    public function info(): Json
    {
        return $this->success(MaintSystemLogic::info(), '');
    }
}
