<?php

declare(strict_types=1);

namespace app\adminapi\controller\cms;

use app\common\logic\cms\CmsAgreementConsentLogic;
use app\common\validate\cms\CmsAgreementConsentValidate;

/**
 * 协议同意记录控制器（后台：协议编辑页里的同意记录抽屉）
 */
class AgreementConsentController extends \app\BaseController
{
    /**
     * 同意记录汇总
     */
    public function stat()
    {
        $params = (new CmsAgreementConsentValidate())->get()->goCheck('stat');

        return $this->success(CmsAgreementConsentLogic::stat((int) ($params['category_id'] ?? 0)), '');
    }

    /**
     * 同意记录列表
     */
    public function lists()
    {
        $params = (new CmsAgreementConsentValidate())->get()->goCheck('lists');

        return $this->success((new CmsAgreementConsentLogic())->lists($params));
    }
}
