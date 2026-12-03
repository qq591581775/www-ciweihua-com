<?php

declare(strict_types=1);

namespace app\api\controller\cms;

use app\BaseController;
use app\common\logic\cms\CmsTagLogic;

/**
 * 内容标签（前台只读）
 */
class TagController extends BaseController
{
    protected array $noNeedLogin = ['lists'];

    /**
     * 标签云（带已发布文章数）
     *
     * @return mixed
     */
    public function lists()
    {
        return $this->success(CmsTagLogic::frontList());
    }
}
