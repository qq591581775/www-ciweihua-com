<?php

declare(strict_types=1);

namespace app\api\controller\cms;

use app\BaseController;
use app\common\logic\cms\CmsLinkLogic;

/**
 * 内容友情链接（前台按分组只读）
 */
class LinkController extends BaseController
{
    protected array $noNeedLogin = ['lists'];

    /**
     * 友情链接分组列表
     *
     * @return mixed
     */
    public function lists()
    {
        return $this->success(CmsLinkLogic::frontList());
    }
}
