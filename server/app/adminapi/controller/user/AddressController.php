<?php

declare(strict_types=1);

namespace app\adminapi\controller\user;

use app\BaseController;
use app\common\enum\user\UserAddressIsDefaultEnum;
use app\common\logic\user\UserAddressLogic;
use app\common\validate\user\UserAddressValidate;

/**
 * 用户收货地址控制器
 *
 * 后台只查与删：地址内容由用户自己在网页端/手机端维护，
 * 管理员替用户改收件人或电话，等于签了一个寄不到的地址。
 */
class AddressController extends BaseController
{
    /**
     * 字典选项：默认标记（含三端统一配色档位），供地址页筛选使用
     */
    public function options()
    {
        return $this->success([
            'is_default' => UserAddressIsDefaultEnum::colorOptions(),
        ]);
    }

    /**
     * 地址汇总
     */
    public function stat()
    {
        return $this->success(UserAddressLogic::stat(), '');
    }

    /**
     * 地址列表
     */
    public function lists()
    {
        $params = (new UserAddressValidate())->goCheck('lists');
        $result = (new UserAddressLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 地址详情
     */
    public function detail()
    {
        $params = (new UserAddressValidate())->goCheck('detail');
        $result = UserAddressLogic::detail($params);

        return $this->success($result);
    }

    /**
     * 删除地址（id 可传单值或数组）
     */
    public function delete()
    {
        $params = (new UserAddressValidate())->post()->goCheck('delete');
        UserAddressLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }
}
