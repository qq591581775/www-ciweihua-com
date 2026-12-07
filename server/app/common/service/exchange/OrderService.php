<?php

declare(strict_types=1);

namespace app\common\service\exchange;

use app\common\exception\BusinessException;
use think\facade\Db;

/**
 * 交易逻辑：下单、撤单、成交结算、账户与持仓
 *
 * 这是演示型撮合：盘口由行情引擎生成虚拟挂单，用户委托按价格条件成交，
 * 资金与持仓在成交时结算，不涉及真实资金和实物交割。
 */
class OrderService
{
    /** 新账户赠送的初始花币 */
    public const INITIAL_BALANCE = 100000;

    /**
     * 取账户，不存在则开户并赠送初始额度
     */
    public static function account(int $userId): array
    {
        $account = Db::name('ex_account')->where('user_id', $userId)->find();
        if ($account) {
            return $account;
        }

        try {
            Db::name('ex_account')->insert([
                'user_id'         => $userId,
                'balance'         => self::INITIAL_BALANCE,
                'initial_balance' => self::INITIAL_BALANCE,
                'create_time'     => date('Y-m-d H:i:s'),
                'update_time'     => date('Y-m-d H:i:s'),
            ]);
            Db::name('ex_log')->insert([
                'user_id'       => $userId,
                'symbol'        => '',
                'type'          => 'grant',
                'amount'        => self::INITIAL_BALANCE,
                'balance_after' => self::INITIAL_BALANCE,
                'qty'           => 0,
                'price'         => 0,
                'remark'        => '新账户体验额度',
                'create_time'   => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // 并发开户时另一请求已插入，忽略唯一键冲突
        }

        return Db::name('ex_account')->where('user_id', $userId)->find() ?: [
            'user_id' => $userId,
            'balance' => 0,
        ];
    }

    /**
     * 可用余额：余额扣除挂单占用
     */
    public static function availableBalance(int $userId): float
    {
        $account = self::account($userId);
        $frozen  = 0.0;

        $orders = Db::name('ex_order')
            ->where('user_id', $userId)
            ->where('side', 'buy')
            ->whereIn('status', ['open', 'partial'])
            ->field('price,qty,filled_qty')
            ->select()
            ->toArray();
        foreach ($orders as $order) {
            $frozen += (float) $order['price'] * ((int) $order['qty'] - (int) $order['filled_qty']);
        }

        return round((float) $account['balance'] - $frozen, 2);
    }

    /**
     * 可卖数量：持仓扣除挂着的卖单
     */
    public static function availableQty(int $userId, string $symbol): int
    {
        $position = Db::name('ex_position')->where('user_id', $userId)->where('symbol', $symbol)->find();
        $frozen   = 0;

        $orders = Db::name('ex_order')
            ->where('user_id', $userId)
            ->where('symbol', $symbol)
            ->where('side', 'sell')
            ->whereIn('status', ['open', 'partial'])
            ->field('qty,filled_qty')
            ->select()
            ->toArray();
        foreach ($orders as $order) {
            $frozen += (int) $order['qty'] - (int) $order['filled_qty'];
        }

        return max(0, (int) ($position['qty'] ?? 0) - $frozen);
    }

    /**
     * 下单
     *
     * @return array 委托记录
     */
    public static function place(int $userId, array $params): array
    {
        $symbol = strtoupper(trim((string) ($params['symbol'] ?? '')));
        $side   = (string) ($params['side'] ?? '');
        $type   = (string) ($params['type'] ?? 'limit');
        $qty    = (int) ($params['qty'] ?? 0);
        $price  = (float) ($params['price'] ?? 0);

        if (!in_array($side, ['buy', 'sell'], true)) {
            throw new BusinessException('交易方向不正确');
        }
        if (!in_array($type, ['limit', 'market'], true)) {
            throw new BusinessException('委托类型不正确');
        }

        $market = Db::name('ex_market')->where('symbol', $symbol)->where('status', 1)->find();
        if (!$market) {
            throw new BusinessException('该品种暂不可交易');
        }

        $minQty = (int) $market['min_qty'];
        $maxQty = (int) $market['max_qty'];
        if ($qty < $minQty || $qty > $maxQty) {
            throw new BusinessException("单笔数量需在 {$minQty}–{$maxQty} 之间");
        }
        if ($qty % $minQty !== 0) {
            throw new BusinessException("数量需为 {$minQty} 的整数倍");
        }

        $tickSize = max(0.01, (float) $market['tick_size']);
        $last     = (float) $market['last_price'];

        if ('limit' === $type) {
            if ($price <= 0) {
                throw new BusinessException('请填写委托价格');
            }
            if (abs($price / $tickSize - round($price / $tickSize)) > 0.0001) {
                throw new BusinessException('委托价格不符合最小变动价位');
            }
        } else {
            $price = $last;
        }

        // 资金 / 持仓校验
        if ('buy' === $side) {
            $need = 'limit' === $type ? $price * $qty : $last * $qty * 1.01;
            if (self::availableBalance($userId) < $need) {
                throw new BusinessException('可用余额不足，请减少数量或先卖出持仓');
            }
        }
        if ('sell' === $side && self::availableQty($userId, $symbol) < $qty) {
            throw new BusinessException('可卖数量不足');
        }

        $orderNo = 'EX' . date('YmdHis') . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $orderId = (int) Db::name('ex_order')->insertGetId([
            'order_no'    => $orderNo,
            'user_id'     => $userId,
            'symbol'      => $symbol,
            'side'        => $side,
            'type'        => $type,
            'price'       => 'market' === $type ? 0 : $price,
            'qty'         => $qty,
            'filled_qty'  => 0,
            'avg_price'   => 0,
            'fee'         => 0,
            'status'      => 'open',
            'create_time' => date('Y-m-d H:i:s'),
            'update_time' => date('Y-m-d H:i:s'),
        ]);

        $order = Db::name('ex_order')->where('id', $orderId)->find();

        // 市价单：立即按对手价成交
        if ('market' === $type) {
            $fillPrice = self::counterPrice($market, $side);
            self::fillOrder($order, $fillPrice, $qty);
        } else {
            // 限价单：价格已经穿过对手价，立即成交一部分
            $counter = self::counterPrice($market, $side);
            $crossed = 'buy' === $side ? $price >= $counter : $price <= $counter;
            if ($crossed) {
                self::fillOrder($order, $counter, $qty);
            }
        }

        return Db::name('ex_order')->where('id', $orderId)->find() ?: $order;
    }

    /**
     * 对手价（买用卖一，卖用买一）
     */
    public static function counterPrice(array $market, string $side): float
    {
        $last     = (float) $market['last_price'];
        $tickSize = max(0.01, (float) $market['tick_size']);
        $spread   = max($tickSize, round($last * 0.0008, 2));

        return round('buy' === $side ? $last + $spread : $last - $spread, 2);
    }

    /**
     * 撤单
     */
    public static function cancel(int $userId, int $orderId): void
    {
        $order = Db::name('ex_order')->where('id', $orderId)->where('user_id', $userId)->find();
        if (!$order) {
            throw new BusinessException('委托不存在');
        }
        if (!in_array($order['status'], ['open', 'partial'], true)) {
            throw new BusinessException('该委托已结束，无法撤单');
        }

        Db::name('ex_order')->where('id', $orderId)->update([
            'status'      => 'canceled',
            'update_time' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * 成交结算（行情撮合与用户即时成交共用）
     */
    public static function fillOrder(array $order, float $price, int $qty): bool
    {
        $price = round($price, 2);
        if ($qty <= 0 || $price <= 0) {
            return false;
        }

        $userId = (int) $order['user_id'];
        $symbol = (string) $order['symbol'];
        $side   = (string) $order['side'];
        $market = Db::name('ex_market')->where('symbol', $symbol)->find();
        $feeRate = (float) ($market['fee_rate'] ?? 0.001);
        $notional = round($price * $qty, 2);
        $fee = round($notional * $feeRate, 2);

        Db::startTrans();
        try {
            self::account($userId);
            $account  = Db::name('ex_account')->where('user_id', $userId)->lock(true)->find();
            $balance  = (float) $account['balance'];
            $position = Db::name('ex_position')->where('user_id', $userId)->where('symbol', $symbol)->lock(true)->find();

            if ('buy' === $side) {
                if ($balance < $notional + $fee) {
                    Db::name('ex_order')->where('id', $order['id'])->update([
                        'status'      => 'canceled',
                        'update_time' => date('Y-m-d H:i:s'),
                    ]);
                    Db::commit();

                    return false;
                }

                $balance -= $notional + $fee;
                $oldQty   = (int) ($position['qty'] ?? 0);
                $oldAvg   = (float) ($position['avg_price'] ?? 0);
                $newQty   = $oldQty + $qty;
                $newAvg   = $newQty > 0 ? (($oldAvg * $oldQty) + $notional) / $newQty : 0;

                if ($position) {
                    Db::name('ex_position')->where('id', $position['id'])->update([
                        'qty'         => $newQty,
                        'avg_price'   => round($newAvg, 2),
                        'update_time' => date('Y-m-d H:i:s'),
                    ]);
                } else {
                    Db::name('ex_position')->insert([
                        'user_id'     => $userId,
                        'symbol'      => $symbol,
                        'qty'         => $newQty,
                        'avg_price'   => round($newAvg, 2),
                        'realized_pnl' => 0,
                        'update_time' => date('Y-m-d H:i:s'),
                    ]);
                }

                $logAmount = -($notional + $fee);
                $logType   = 'buy';
                $remark    = sprintf('买入 %s %d%s @ %.2f，手续费 %.2f', $symbol, $qty, $market['unit'] ?? '', $price, $fee);
            } else {
                $heldQty = (int) ($position['qty'] ?? 0);
                if ($heldQty < $qty) {
                    Db::rollback();

                    return false;
                }

                $avgPrice   = (float) ($position['avg_price'] ?? 0);
                $realized   = round(($price - $avgPrice) * $qty - $fee, 2);
                $balance   += $notional - $fee;
                $newQty     = $heldQty - $qty;

                Db::name('ex_position')->where('id', $position['id'])->update([
                    'qty'          => $newQty,
                    'realized_pnl' => round((float) $position['realized_pnl'] + $realized, 2),
                    'update_time'  => date('Y-m-d H:i:s'),
                ]);

                $logAmount = $notional - $fee;
                $logType   = 'sell';
                $remark    = sprintf('卖出 %s %d%s @ %.2f，手续费 %.2f', $symbol, $qty, $market['unit'] ?? '', $price, $fee);
            }

            Db::name('ex_account')->where('user_id', $userId)->update([
                'balance'     => round($balance, 2),
                'update_time' => date('Y-m-d H:i:s'),
            ]);

            Db::name('ex_log')->insert([
                'user_id'       => $userId,
                'symbol'        => $symbol,
                'type'          => $logType,
                'amount'        => round($logAmount, 2),
                'balance_after' => round($balance, 2),
                'qty'           => $qty,
                'price'         => $price,
                'remark'        => $remark,
                'create_time'   => date('Y-m-d H:i:s'),
            ]);

            $filledQty = (int) $order['filled_qty'] + $qty;
            $avgPrice  = $filledQty > 0
                ? (((float) $order['avg_price'] * (int) $order['filled_qty']) + $notional) / $filledQty
                : $price;

            Db::name('ex_order')->where('id', $order['id'])->update([
                'filled_qty'  => $filledQty,
                'avg_price'   => round($avgPrice, 2),
                'fee'         => round((float) $order['fee'] + $fee, 2),
                'status'      => $filledQty >= (int) $order['qty'] ? 'filled' : 'partial',
                'update_time' => date('Y-m-d H:i:s'),
            ]);

            MarketEngine::writeTrade($symbol, $price, $qty, $side, 'user', $userId, (int) $order['id'], $fee);

            Db::commit();

            return true;
        } catch (\Throwable $e) {
            Db::rollback();

            throw $e;
        }
    }
}
