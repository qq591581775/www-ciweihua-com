<?php

declare(strict_types=1);

namespace app\common\service\exchange;

use think\facade\Db;

/**
 * 行情读取与资产视图
 */
class ExchangeService
{
    /**
     * 品种列表（带涨跌与成交额）
     */
    public static function markets(): array
    {
        MarketEngine::ensureFresh();

        $rows = Db::name('ex_market')
            ->where('status', 1)
            ->order('sort', 'asc')
            ->select()
            ->toArray();

        return array_map(static function (array $row): array {
            return [
                'symbol'     => $row['symbol'],
                'name'       => $row['name'],
                'slug'       => $row['slug'],
                'unit'       => $row['unit'],
                'icon'       => $row['icon'],
                'last'       => (float) $row['last_price'],
                'prevClose'  => (float) $row['prev_close'],
                'high'       => (float) $row['high_price'],
                'low'        => (float) $row['low_price'],
                'changePct'  => (float) $row['change_pct'],
                'change'     => round((float) $row['last_price'] - (float) $row['prev_close'], 2),
                'volume'     => (int) $row['volume'],
                'turnover'   => (float) $row['turnover'],
                'tickSize'   => (float) $row['tick_size'],
                'minQty'     => (int) $row['min_qty'],
                'maxQty'     => (int) $row['max_qty'],
                'feeRate'    => (float) $row['fee_rate'],
            ];
        }, $rows);
    }

    /**
     * 单个品种
     */
    public static function market(string $symbol): ?array
    {
        MarketEngine::ensureFresh();

        $symbol = strtoupper($symbol);
        foreach (self::markets() as $item) {
            if ($item['symbol'] === $symbol) {
                return $item;
            }
        }

        return null;
    }

    /**
     * K 线
     */
    public static function klines(string $symbol, string $period, int $limit = 120): array
    {
        MarketEngine::ensureFresh();

        $period = array_key_exists($period, MarketEngine::PERIODS) ? $period : '1m';
        $limit  = max(10, min(500, $limit));

        $rows = Db::name('ex_kline')
            ->where('symbol', strtoupper($symbol))
            ->where('period', $period)
            ->order('open_time', 'desc')
            ->limit($limit)
            ->select()
            ->toArray();

        $rows = array_reverse($rows);

        $points = [];
        foreach ($rows as $row) {
            $points[] = [
                'time'     => (int) $row['open_time'],
                'open'     => (float) $row['open'],
                'high'     => (float) $row['high'],
                'low'      => (float) $row['low'],
                'close'    => (float) $row['close'],
                'volume'   => (int) $row['volume'],
            ];
        }

        if (count($points) < $limit) {
            $points = array_merge(self::syntheticHistory($symbol, $period, $limit - count($points), $points), $points);
        }

        return $points;
    }

    /**
     * 补齐历史 K 线
     *
     * 站点刚上线时库里只有最近几根，图表会很空。这里按品种波动率
     * 从最新一根往前倒推，用「品种+周期+时间」做种子，保证每次刷新形状一致。
     */
    private static function syntheticHistory(string $symbol, string $period, int $missing, array $existing): array
    {
        if ($missing <= 0) {
            return [];
        }

        $symbol = strtoupper($symbol);
        $step   = MarketEngine::PERIODS[$period];
        $vol    = (float) Db::name('ex_market')->where('symbol', $symbol)->value('vol_sigma');
        $sigma  = $vol > 0 ? $vol : 0.01;
        $last   = (float) Db::name('ex_market')->where('symbol', $symbol)->value('last_price');

        // 用已有 K 线的平均成交量做基准，避免补齐的历史量柱比真实量柱小一个量级
        $avgVolume = 0;
        if ($existing) {
            $avgVolume = (int) (array_sum(array_column($existing, 'volume')) / max(1, count($existing)));
        }
        $avgVolume = $avgVolume > 0 ? $avgVolume : 600;

        $firstTime  = $existing ? (int) $existing[0]['time'] : intdiv(time(), $step) * $step;
        $close      = $existing ? (float) $existing[0]['open'] : ($last > 0 ? $last : 1);

        $bars = [];
        for ($i = $missing - 1; $i >= 0; $i--) {
            $time = $firstTime - ($missing - $i) * $step;

            $r     = self::noise($symbol . $period . $time . 'r') * $sigma;
            $open  = $close / (1 + $r);
            $high  = max($open, $close) * (1 + abs(self::noise($symbol . $period . $time . 'h')) * $sigma * 0.6);
            $low   = min($open, $close) * (1 - abs(self::noise($symbol . $period . $time . 'l')) * $sigma * 0.6);

            $bars[$i] = [
                'time'   => $time,
                'open'   => round($open, 2),
                'high'   => round($high, 2),
                'low'    => round($low, 2),
                'close'  => round($close, 2),
                'volume' => (int) round($avgVolume * (0.35 + abs(self::noise($symbol . $period . $time . 'v')) * 1.1)),
            ];

            $close = $open;
        }

        ksort($bars);

        return array_values($bars);
    }

    /**
     * -1 ~ 1 的确定性噪声
     */
    private static function noise(string $seed): float
    {
        return (crc32($seed) % 2000) / 1000 - 1;
    }

    /**
     * 五档盘口（虚拟做市挂单）
     */
    public static function depth(string $symbol): array
    {
        $market = self::market($symbol);
        if (!$market) {
            return ['asks' => [], 'bids' => [], 'last' => 0];
        }

        $last   = (float) $market['last'];
        $tick   = max(0.01, (float) $market['tickSize']);
        $step   = max($tick, round($last * 0.0012, 2));
        $minute = intdiv(time(), 60);

        $asks = [];
        $bids = [];
        for ($level = 1; $level <= 5; $level++) {
            $askPrice = round($last + $step * $level, 2);
            $bidPrice = round($last - $step * $level, 2);
            if ($bidPrice <= 0) {
                $bidPrice = $tick;
            }

            $asks[] = [
                'price' => $askPrice,
                'qty'   => self::levelQty($symbol . 'a' . $level . $minute, $market),
            ];
            $bids[] = [
                'price' => $bidPrice,
                'qty'   => self::levelQty($symbol . 'b' . $level . $minute, $market),
            ];
        }

        return ['asks' => $asks, 'bids' => $bids, 'last' => $last];
    }

    /**
     * 档位挂单量：按符号与分钟取确定性随机，刷新时不会乱跳
     */
    private static function levelQty(string $seed, array $market): int
    {
        $hash = crc32($seed);
        $base = max(60, intdiv((int) $market['volume'] ?: 2000, 40));

        return max(10, ($hash % $base) + intdiv($base, 2));
    }

    /**
     * 最近成交
     */
    public static function trades(string $symbol, int $limit = 30): array
    {
        MarketEngine::ensureFresh();

        $rows = Db::name('ex_trade')
            ->where('symbol', strtoupper($symbol))
            ->order('id', 'desc')
            ->limit(max(1, min(100, $limit)))
            ->field('id,price,qty,side,source,create_time')
            ->select()
            ->toArray();

        return array_map(static fn (array $row): array => [
            'id'    => (int) $row['id'],
            'price' => (float) $row['price'],
            'qty'   => (int) $row['qty'],
            'side'  => $row['side'],
            'time'  => substr((string) $row['create_time'], 11, 8),
        ], $rows);
    }

    /**
     * 我的资产
     */
    public static function summary(int $userId): array
    {
        $account   = OrderService::account($userId);
        $balance   = (float) $account['balance'];
        $available = OrderService::availableBalance($userId);

        $positions = self::positions($userId);
        $marketValue = 0.0;
        $floatingPnl = 0.0;
        $realizedPnl = 0.0;

        foreach ($positions as $position) {
            $marketValue += $position['marketValue'];
            $floatingPnl += $position['floatingPnl'];
            $realizedPnl += $position['realizedPnl'];
        }

        return [
            'balance'     => round($balance, 2),
            'available'   => round($available, 2),
            'frozen'      => round($balance - $available, 2),
            'marketValue' => round($marketValue, 2),
            'totalAssets' => round($balance + $marketValue, 2),
            'floatingPnl' => round($floatingPnl, 2),
            'realizedPnl' => round($realizedPnl, 2),
            'initial'     => (float) $account['initial_balance'],
        ];
    }

    /**
     * 我的持仓
     */
    public static function positions(int $userId): array
    {
        MarketEngine::ensureFresh();

        $rows = Db::name('ex_position')
            ->where('user_id', $userId)
            ->where('qty', '>', 0)
            ->select()
            ->toArray();

        $markets = [];
        foreach (self::markets() as $item) {
            $markets[$item['symbol']] = $item;
        }

        $positions = [];
        foreach ($rows as $row) {
            $market = $markets[$row['symbol']] ?? null;
            if (!$market) {
                continue;
            }

            $qty       = (int) $row['qty'];
            $avgPrice  = (float) $row['avg_price'];
            $last      = (float) $market['last'];
            $cost      = $avgPrice * $qty;
            $value     = $last * $qty;
            $pnl       = $value - $cost;

            $positions[] = [
                'symbol'       => $row['symbol'],
                'name'         => $market['name'],
                'unit'         => $market['unit'],
                'qty'          => $qty,
                'avgPrice'     => round($avgPrice, 2),
                'last'         => $last,
                'marketValue'  => round($value, 2),
                'cost'         => round($cost, 2),
                'floatingPnl'  => round($pnl, 2),
                'floatingPct'  => $cost > 0 ? round($pnl / $cost * 100, 2) : 0,
                'realizedPnl'  => round((float) $row['realized_pnl'], 2),
                'changePct'    => (float) $market['changePct'],
            ];
        }

        usort($positions, static fn (array $a, array $b): int => $b['marketValue'] <=> $a['marketValue']);

        return $positions;
    }

    /**
     * 我的委托
     */
    public static function orders(int $userId, string $status = 'all', int $limit = 50): array
    {
        $query = Db::name('ex_order')->where('user_id', $userId);

        if ('open' === $status) {
            $query->whereIn('status', ['open', 'partial']);
        } elseif ('history' === $status) {
            $query->whereIn('status', ['filled', 'canceled']);
        }

        $rows = $query->order('id', 'desc')->limit(max(1, min(100, $limit)))->select()->toArray();

        return array_map(static fn (array $row): array => [
            'id'         => (int) $row['id'],
            'orderNo'    => $row['order_no'],
            'symbol'     => $row['symbol'],
            'side'       => $row['side'],
            'type'       => $row['type'],
            'price'      => (float) $row['price'],
            'qty'        => (int) $row['qty'],
            'filledQty'  => (int) $row['filled_qty'],
            'avgPrice'   => (float) $row['avg_price'],
            'fee'        => (float) $row['fee'],
            'status'     => $row['status'],
            'time'       => substr((string) $row['create_time'], 5, 14),
        ], $rows);
    }

    /**
     * 资金流水
     */
    public static function logs(int $userId, int $limit = 30): array
    {
        $rows = Db::name('ex_log')
            ->where('user_id', $userId)
            ->order('id', 'desc')
            ->limit(max(1, min(100, $limit)))
            ->select()
            ->toArray();

        return array_map(static fn (array $row): array => [
            'id'     => (int) $row['id'],
            'type'   => $row['type'],
            'symbol' => $row['symbol'],
            'amount' => (float) $row['amount'],
            'balance'=> (float) $row['balance_after'],
            'qty'    => (int) $row['qty'],
            'price'  => (float) $row['price'],
            'remark' => $row['remark'],
            'time'   => substr((string) $row['create_time'], 5, 14),
        ], $rows);
    }
}
