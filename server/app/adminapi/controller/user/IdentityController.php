<?php

declare(strict_types=1);

namespace app\adminapi\controller\user;

use app\BaseController;
use app\common\enum\user\UserIdentityStatusEnum;
use app\common\enum\user\UserNationEnum;
use app\common\enum\user\UserSexEnum;
use app\common\logic\user\UserIdentityLogic;
use app\common\validate\user\UserIdentityValidate;

/**
 * 用户实名认证控制器
 *
 * 后台只有查询、审核与删除：证件信息由用户在网页端/手机端提交，管理员改的是判词，
 * 不代用户填证件——平台替用户造一份实名，这份实名就再也没有证据价值。
 */
class IdentityController extends BaseController
{
    /**
     * 字典选项：审核状态 / 性别 / 民族，三个下拉同源，页面不各写一份
     */
    public function options()
    {
        return $this->success([
            'status' => UserIdentityStatusEnum::colorOptions(),
            'sex'    => UserSexEnum::colorOptions(),
            'nation' => UserNationEnum::nameOptions(),
        ]);
    }

    /**
     * 省市区三级联动字典
     *
     * 与证件号识别用的是同一份区划数据（app/common/data/id_card_region.php），
     * 只在审核弹窗打开时取一次，所以不并进 options——列表页每次都要调 options，不该背上这几十万字节的字典。
     */
    public function regions()
    {
        return $this->success(['list' => UserIdentityLogic::regionOptions()]);
    }

    /**
     * 实名列表
     */
    public function lists()
    {
        $params = (new UserIdentityValidate())->goCheck('lists');
        $result = (new UserIdentityLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 实名详情
     */
    public function detail()
    {
        $params = (new UserIdentityValidate())->goCheck('detail');
        $result = UserIdentityLogic::detail($params);

        return $this->success($result);
    }

    /**
     * 审核实名（状态与补齐栏位一次提交）
     */
    public function audit()
    {
        $params = (new UserIdentityValidate())->post()->goCheck('audit');
        UserIdentityLogic::audit($params);

        return $this->success([], '审核成功', 1);
    }

    /**
     * 删除实名记录（id 可传单值或数组）
     */
    public function delete()
    {
        $params = (new UserIdentityValidate())->post()->goCheck('delete');
        UserIdentityLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }
}
