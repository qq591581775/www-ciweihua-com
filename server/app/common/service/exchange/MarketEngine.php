<?php

declare(strict_types=1);

namespace app\common\service\exchange;

use think\facade\Db;

/**
 * 行情引擎
 *
 * 交易所没有外部真实行情源，价格由带均值回归的随机游走生成：
 * 每次推进按品种波动率走一小步，并向基准价缓慢回归，避免长期单边跑飞。
 * 推进由两个入口触发：
 *   1. 接口读取前懒推进（ensureFresh）：保证用户看到的行情是新鲜的；
 *   2. 计划任务 exchange:tick 每分钟推进一次：无人访问时行情也继续走。
 */
class MarketEngine
{
    /** 单步间隔（秒） */
    public const TICK_SECONDS = 5;

    /** 单次最多补的步数，防止长时间停机后一次写太多 */
    private const MAX_STEPS = 30;

    /** K 线周期（秒） */
    public const PERIODS = [
        '1m' => 60,
        '5m' => 300,
        '15m' => 900,
        '1h' => 3600,
        '1d' => 86400,
    ];

    /**
     * 读取行情前懒推进：最旧的品种超过一个步长才真正推进
     */
    public static function ensureFresh(): void
    {
        try {
            $oldest = (int) Db::name('ex_market')->where('status', 1)->min('tick_at');
            if (0 === $oldest || (time() - $oldest) < self::TICK_SECONDS) {
                return;
            }

            self::tickAll();
        } catch (\Throwable $e) {
            // 推进失败不能影响行情读取，继续返回上一笔价格
        }
    }

    /**
     * 推进全部品种
     *
     * @return array{markets:int,time:int}
     */
    public static function tickAll(): array
    {
        // 多应用模式下 runtime_path() 指向 runtime/{应用}/，锁文件统一放在 runtime/ 根目录
        $lockDir = rtrim(dirname(runtime_path()), '/') . '/';
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0755, true);
        }
        $handle = @fopen($lockDir . 'exchange_tick.lock', 'c');
        if (false === $handle) {
            return ['markets' => 0, 'time' => time()];
        }

        // 非阻塞锁：多个请求同时到达时只让一个进程推进，其余直接读旧行情
        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);

            return ['markets' => 0, 'time' => time()];
        }

        try {
            $now     = time();
            $markets = Db::name('ex_market')->where('status', 1)->select()->toArray();
            $count   = 0;

            foreach ($markets as $market) {
                // 首次上线（tick_at 为空）只走一步，避免一次性补几十步历史
                $elapsed = (int) $market['tick_at'] > 0 ? max(0, $now - (int) $market['tick_at']) : 0;
                $steps   = $elapsed > 0 ? (int) ceil($elapsed / self::TICK_SECONDS) : 1;
                $steps   = max(1, min(self::MAX_STEPS, $steps));

                self::advance($market, $steps, $now);
                $count++;
            }

            return ['markets' => $count, 'time' => $now];
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * 单个品种推进若干步
     */
    private static function advance(array $market, int $steps, int $now): void
    {
        $base     = max(0.01, (float) $market['base_price']);
        $price    = (float) $market['last_price'] ?: $base;
        $sigma    = max(0.001, (float) $market['vol_sigma']);
        $tickSize = max(0.01, (float) $market['tick_size']);
        $symbol   = (string) $market['symbol'];

        // 跨日重置当日统计
        $sessionDate = date('Y-m-d', $now);
        $prevClose   = (float) $market['prev_close'];
        $high        = (float) $market['high_price'];
        $low         = (float) $market['low_price'];
        $volume      = (int) $market['volume'];
        $turnover    = (float) $market['turnover'];

        if ((string) ($market['session_date'] ?? '') !== $sessionDate) {
            $prevClose = $price;
            $high      = $price;
            $low       = $price;
            $volume    = 0;
            $turnover  = 0;
        }

        for ($i = 0; $i < $steps; $i++) {
            $stepTime = $now - ($steps - 1 - $i) * self::TICK_SECONDS;

            // 均值回归 + 正态扰动
            $revert = 0.035 * (($base - $price) / $base);
            $price  = $price * exp($revert + $sigma * self::randn());
            $price  = max($base * 0.55, min($base * 2.2, $price));
            $price  = round(round($price / $tickSize) * $tickSize, 2);
            $price  = max($tickSize, $price);

            $qty   = random_int(20, 600);
            $side  = $price >= $base ? 'buy' : 'sell';

            $high     = max($high, $price);
            $low      = min($low, $price);
            $volume  += $qty;
            $turnover += $price * $qty;

            self::writeTrade($symbol, $price, $qty, $side, 'market', 0, 0, 0.0);
            self::writeKlines($symbol, $price, $qty, $stepTime);
        }

        $changePct = $prevClose > 0 ? ($price - $prevClose) / $prevClose * 100 : 0.0;

        Db::name('ex_market')->where('id', $market['id'])->update([
            'last_price'   => $price,
            'prev_close'   => $prevClose,
            'high_price'   => $high,
            'low_price'    => $low,
            'volume'       => $volume,
            'turnover'     => $turnover,
            'change_pct'   => round($changePct, 2),
            'session_date' => $sessionDate,
            'tick_at'      => $now,
        ]);

        // 让挂在盘口的委托跟随最新价成交
        self::matchResting($symbol, $price);
    }

    /**
     * 撮合挂单：买单价格不低于最新价、卖单价格不高于最新价即成交
     */
    private static function matchResting(string $symbol, float $lastPrice): void
    {
        $orders = Db::name('ex_order')
            ->where('symbol', $symbol)
            ->whereIn('status', ['open', 'partial'])
            ->order('id', 'asc')
            ->limit(50)
            ->select()
            ->toArray();

        foreach ($orders as $order) {
            $remaining = (int) $order['qty'] - (int) $order['filled_qty'];
            if ($remaining <= 0) {
                continue;
            }

            $price  = (float) $order['price'];
            $isBuy  = 'buy' === $order['side'];
            $canFill = $isBuy ? $lastPrice <= $price : $lastPrice >= $price;
            if (!$canFill) {
                continue;
            }

            // 成交价取对用户更有利的一侧
            $fillPrice = $isBuy ? min($price, $lastPrice) : max($price, $lastPrice);
            OrderService::fillOrder($order, $fillPrice, $remaining);
        }
    }

    /**
     * 写一笔成交
     */
    public static function writeTrade(
        string $symbol,
        float $price,
        int $qty,
        string $side,
        string $source,
        int $userId = 0,
        int $orderId = 0,
        float $fee = 0.0
    ): int {
        Db::name('ex_trade')->insert([
            'symbol'      => $symbol,
            'price'       => $price,
            'qty'         => $qty,
            'side'        => $side,
            'source'      => $source,
            'user_id'     => $userId,
            'order_id'    => $orderId,
            'fee'         => $fee,
            'create_time' => date('Y-m-d H:i:s'),
        ]);

        return (int) Db::name('ex_trade')->getLastInsID();
    }

    /**
     * 聚合写入各周期 K 线（不存在则建，存在则合并）
     */
    public static function writeKlines(string $symbol, float $price, int $qty, int $time): void
    {
        $values = [];
        $binds  = [];

        foreach (self::PERIODS as $period => $seconds) {
            $values[] = '(?,?,?,?,?,?,?,?,?)';
            array_push(
                $binds,
                $symbol,
                $period,
                intdiv($time, $seconds) * $seconds,
                $price,
                $price,
                $price,
                $price,
                $qty,
                $price * $qty
            );
        }

        // 五个周期一次写完，减少每步的往返次数
        Db::execute(
            'INSERT INTO `ex_kline` (`symbol`,`period`,`open_time`,`open`,`high`,`low`,`close`,`volume`,`turnover`)
             VALUES ' . implode(',', $values) . '
             ON DUPLICATE KEY UPDATE
               `high` = GREATEST(`high`, VALUES(`high`)),
               `low` = LEAST(`low`, VALUES(`low`)),
               `close` = VALUES(`close`),
               `volume` = `volume` + VALUES(`volume`),
               `turnover` = `turnover` + VALUES(`turnover`)',
            $binds
        );
    }

    /**
     * 标准正态分布随机数（Box-Muller）
     */
    private static function randn(): float
    {
        $u1 = max(1e-9, random_int(1, PHP_INT_MAX - 1) / PHP_INT_MAX);
        $u2 = random_int(1, PHP_INT_MAX - 1) / PHP_INT_MAX;

        return sqrt(-2.0 * log($u1)) * cos(2.0 * M_PI * $u2);
    }
}
