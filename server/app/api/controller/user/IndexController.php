<?php

declare(strict_types=1);

namespace app\api\controller\user;

use app\BaseController;
use app\common\exception\BusinessException;
use app\common\logic\user\UserAccountLogic;
use app\common\validate\user\UserValidate;

/**
 * 用户个人信息（个人中心/资料/密码/手机号/邮箱）
 */
class IndexController extends BaseController
{
    /**
     * 获取个人中心
     */
    public function center()
    {
        $data = (new UserAccountLogic())->center($this->request->userInfo);

        return $this->success($data, '');
    }

    /**
     * 获取个人信息
     */
    public function info()
    {
        $result = (new UserAccountLogic())->info($this->request->userId);

        return $this->success($result);
    }

    /**
     * 修改密码
     */
    public function changePassword()
    {
        $params = (new UserValidate())->post()->goCheck('changePassword');
        (new UserAccountLogic())->changePassword($params, $this->request->userId);

        return $this->success([], '操作成功', 1);
    }

    /**
     * 编辑用户信息
     */
    public function setInfo()
    {
        $field = $this->request->post('field');
        $extra = ['id' => $this->request->userId];

        // 实名相关字段核心不支持
        if (in_array($field, ['real_name', 'sex', 'birthday'], true)) {
            throw new BusinessException('当前版本未内置实名认证');
        }

        $params = (new UserValidate())->post()->goCheck('setSelf', $extra);
        (new UserAccountLogic())->setInfo($this->request->userId, $params);

        return $this->success([], '操作成功', 1);
    }

    /**
     * 绑定/变更 手机号
     *
     * id 交给验证器排除自己：换绑时本人当前号码不该被判成「已被使用」，
     * 而别人占着这个号要在写库前就拦下来（库里 mobile 是唯一索引）
     */
    public function bindMobile()
    {
        $params            = (new UserValidate())->post()->goCheck('bindMobile', ['id' => $this->request->userId]);
        $params['user_id'] = $this->request->userId;
        (new UserAccountLogic())->bindMobile($params);

        return $this->success([], '绑定成功', 1);
    }

    /**
     * 绑定/变更 邮箱
     */
    public function bindEmail()
    {
        $params            = (new UserValidate())->post()->goCheck('bindEmail', ['id' => $this->request->userId]);
        $params['user_id'] = $this->request->userId;
        (new UserAccountLogic())->bindEmail($params);

        return $this->success([], '绑定成功', 1);
    }
}
