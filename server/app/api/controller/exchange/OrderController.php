<?php

declare(strict_types=1);

namespace app\api\controller\exchange;

use app\BaseController;
use app\common\service\exchange\ExchangeService;
use app\common\service\exchange\OrderService;

/**
 * 委托接口（需登录）
 */
class OrderController extends BaseController
{
    /**
     * 下单：限价 / 市价，买 / 卖
     */
    public function create()
    {
        $order = OrderService::place((int) $this->request->userId, $this->request->post());

        return $this->success([
            'id'        => (int) $order['id'],
            'orderNo'   => $order['order_no'],
            'status'    => $order['status'],
            'filledQty' => (int) $order['filled_qty'],
            'avgPrice'  => (float) $order['avg_price'],
            'fee'       => (float) $order['fee'],
        ], '委托已提交', 1);
    }

    /**
     * 撤单
     */
    public function cancel()
    {
        $id = (int) $this->request->post('id', 0);
        OrderService::cancel((int) $this->request->userId, $id);

        return $this->success([], '已撤单', 1);
    }

    /**
     * 我的委托
     */
    public function lists()
    {
        $status = (string) $this->request->get('status', 'all');

        return $this->success(ExchangeService::orders((int) $this->request->userId, $status));
    }
}
