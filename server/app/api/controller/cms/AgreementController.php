<?php

declare(strict_types=1);

namespace app\api\controller\cms;

use app\BaseController;
use app\common\logic\cms\CmsAgreementConsentLogic;
use app\common\logic\cms\CmsAgreementVersionLogic;
use app\common\model\cms\CmsCategory;
use app\common\validate\cms\CmsAgreementConsentValidate;

/**
 * 协议同意（前台：登录用户阅读协议后留痕）
 */
class AgreementController extends BaseController
{
    /**
     * 同意当前生效版本
     */
    public function consent()
    {
        $params = (new CmsAgreementConsentValidate())->post()->goCheck('consent');
        $category = $this->findCategory((string) $params['slug']);

        $version = CmsAgreementVersionLogic::latestPublished((int) $category->id);
        if (empty($version)) {
            $version = CmsAgreementVersionLogic::ensureBaseline($category);
        }
        if (empty($version)) {
            return $this->error('协议版本不存在');
        }

        $consent = CmsAgreementConsentLogic::record(
            (int) $this->request->userId,
            (int) $category->id,
            (int) $version['id'],
            CmsAgreementConsentLogic::SCENE_VIEW,
            (string) ($params['terminal'] ?? 'web')
        );

        return $this->success([
            'version_id' => (int) $version['id'],
            'version'    => (string) $version['version'],
            'agreed_at'  => (string) $consent['create_time'],
        ], '已记录同意', 1);
    }

    /**
     * 当前用户对该协议的同意状态
     */
    public function status()
    {
        $params = (new CmsAgreementConsentValidate())->get()->goCheck('status');
        $category = $this->findCategory((string) $params['slug']);

        return $this->success(CmsAgreementConsentLogic::status(
            (int) $this->request->userId,
            (int) $category->id
        ));
    }

    /**
     * 按别名取显示中的协议栏目
     *
     * @param string $slug
     * @return CmsCategory
     */
    private function findCategory(string $slug): CmsCategory
    {
        $category = CmsCategory::where('slug', strtolower(trim($slug)))
            ->where('type', \app\common\enum\cms\CmsCategoryTypeEnum::AGREEMENT->value)
            ->where('status', \app\common\enum\cms\CmsStatusEnum::SHOW->value)
            ->findOrEmpty();
        if ($category->isEmpty()) {
            throw new \app\common\exception\BusinessException('协议不存在或已下线');
        }

        return $category;
    }
}
