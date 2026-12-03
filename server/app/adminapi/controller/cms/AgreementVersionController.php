<?php

declare(strict_types=1);

namespace app\adminapi\controller\cms;

use app\common\logic\cms\CmsAgreementVersionLogic;
use app\common\validate\cms\CmsAgreementVersionValidate;

/**
 * 协议版本控制器（后台：协议编辑页里的版本记录抽屉）
 */
class AgreementVersionController extends \app\BaseController
{
    /**
     * 版本汇总
     */
    public function stat()
    {
        return $this->success(CmsAgreementVersionLogic::stat((int) $this->request->get('category_id', 0)), '');
    }

    /**
     * 版本列表
     */
    public function lists()
    {
        $params = (new CmsAgreementVersionValidate())->get()->goCheck('lists');

        return $this->success((new CmsAgreementVersionLogic())->lists($params));
    }

    /**
     * 版本详情（含正文）
     */
    public function detail()
    {
        $params = (new CmsAgreementVersionValidate())->get()->goCheck('detail');

        return $this->success((new CmsAgreementVersionLogic())->detail((int) $params['id']), '');
    }
}
