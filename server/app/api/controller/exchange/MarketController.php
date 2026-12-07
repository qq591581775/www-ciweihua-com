<?php

declare(strict_types=1);

namespace app\api\controller\exchange;

use app\BaseController;
use app\common\exception\BusinessException;
use app\common\service\exchange\ExchangeService;

/**
 * 行情接口（免登录）
 */
class MarketController extends BaseController
{
    protected array $noNeedLogin = ['*'];

    /**
     * 行情列表：涨跌、成交额、品种信息
     */
    public function lists()
    {
        $markets = ExchangeService::markets();

        $turnover = array_sum(array_column($markets, 'turnover'));
        $up       = count(array_filter($markets, static fn (array $m): bool => $m['changePct'] > 0));
        $down     = count(array_filter($markets, static fn (array $m): bool => $m['changePct'] < 0));

        return $this->success([
            'list'   => $markets,
            'stat'   => [
                'count'    => count($markets),
                'turnover' => round($turnover, 2),
                'up'       => $up,
                'down'     => $down,
                'flat'     => count($markets) - $up - $down,
            ],
            'serverTime' => date('H:i:s'),
        ]);
    }

    /**
     * 单品种详情
     */
    public function detail()
    {
        $symbol = (string) $this->request->get('symbol', '');
        $market = ExchangeService::market($symbol);
        if (!$market) {
            throw new BusinessException('品种不存在');
        }

        return $this->success([
            'market' => $market,
            'depth'  => ExchangeService::depth($symbol),
            'trades' => ExchangeService::trades($symbol, 20),
        ]);
    }

    /**
     * K 线
     */
    public function klines()
    {
        $symbol = (string) $this->request->get('symbol', '');
        $period = (string) $this->request->get('period', '1m');
        $limit  = (int) $this->request->get('limit', 120);

        return $this->success([
            'symbol' => strtoupper($symbol),
            'period' => $period,
            'points' => ExchangeService::klines($symbol, $period, $limit),
        ]);
    }

    /**
     * 盘口
     */
    public function depth()
    {
        $symbol = (string) $this->request->get('symbol', '');

        return $this->success(ExchangeService::depth($symbol));
    }

    /**
     * 最近成交
     */
    public function trades()
    {
        $symbol = (string) $this->request->get('symbol', '');

        return $this->success(ExchangeService::trades($symbol, (int) $this->request->get('limit', 30)));
    }
}
