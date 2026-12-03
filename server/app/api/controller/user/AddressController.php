<?php

declare(strict_types=1);

namespace app\api\controller\user;

use app\BaseController;
use app\common\logic\user\UserAddressLogic;
use app\common\validate\user\UserAddressValidate;

/**
 * 我的收货地址（归属一律取登录态里的 userId，请求里传 user_id 不算数）
 */
class AddressController extends BaseController
{
    /**
     * 我的地址列表（默认地址排最前）
     */
    public function lists()
    {
        return $this->success(UserAddressLogic::mine((int) $this->request->userId));
    }

    /**
     * 新增收货地址
     */
    public function add()
    {
        $params = (new UserAddressValidate())->post()->goCheck('add');
        $result = UserAddressLogic::add((int) $this->request->userId, $params);

        return $this->success($result, '添加成功', 1);
    }

    /**
     * 编辑收货地址
     */
    public function edit()
    {
        $params = (new UserAddressValidate())->post()->goCheck('edit');
        UserAddressLogic::edit((int) $this->request->userId, $params);

        return $this->success([], '编辑成功', 1);
    }

    /**
     * 设为默认地址
     */
    public function setDefault()
    {
        $params = (new UserAddressValidate())->post()->goCheck('setDefault');
        UserAddressLogic::setDefault((int) $this->request->userId, (int) $params['id']);

        return $this->success([], '已设为默认', 1);
    }

    /**
     * 删除收货地址
     */
    public function delete()
    {
        $params = (new UserAddressValidate())->post()->goCheck('remove');
        UserAddressLogic::removeOwn((int) $this->request->userId, (int) $params['id']);

        return $this->success([], '删除成功', 1);
    }
}
