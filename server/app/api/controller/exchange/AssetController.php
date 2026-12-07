<?php

declare(strict_types=1);

namespace app\api\controller\exchange;

use app\BaseController;
use app\common\service\exchange\ExchangeService;

/**
 * 资产接口（需登录）
 */
class AssetController extends BaseController
{
    /**
     * 资产总览
     */
    public function summary()
    {
        return $this->success(ExchangeService::summary((int) $this->request->userId));
    }

    /**
     * 持仓
     */
    public function positions()
    {
        return $this->success(ExchangeService::positions((int) $this->request->userId));
    }

    /**
     * 资金流水
     */
    public function logs()
    {
        return $this->success(ExchangeService::logs((int) $this->request->userId, (int) $this->request->get('limit', 30)));
    }
}
