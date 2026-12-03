<?php

declare(strict_types=1);

namespace app\api\controller\cms;

use app\BaseController;
use app\common\logic\cms\CmsAdLogic;

/**
 * 内容广告（前台：按广告位标识取当前有效投放）
 */
class AdController extends BaseController
{
    protected array $noNeedLogin = ['lists'];

    /**
     * 广告列表
     *
     * @return mixed
     */
    public function lists()
    {
        $code = trim((string) $this->request->get('code', ''));

        return $this->success('' === $code ? [] : CmsAdLogic::listByPosition($code));
    }
}
