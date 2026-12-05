<?php

declare(strict_types=1);

namespace app\api\controller\cms;

use app\BaseController;
use app\common\logic\cms\CmsCategoryLogic;

/**
 * 内容栏目（前台：导航树与单页正文，只读）
 */
class CategoryController extends BaseController
{
    protected array $noNeedLogin = ['tree','detail','agreement'];
    /**
     * 栏目导航树（只含显示中的栏目）
     */
    public function tree()
    {
        return $this->success(CmsCategoryLogic::frontTree());
    }

    /**
     * 单页栏目正文（非单页栏目返回空，前端按「没有这一页」处理）
     */
    public function detail()
    {
        return $this->success(CmsCategoryLogic::frontDetail((int) $this->request->get('id')));
    }

    /**
     * 协议栏目（按别名取，前台用无头无尾的独立页渲染）
     */
    public function agreement()
    {
        return $this->success(CmsCategoryLogic::frontAgreement((string) $this->request->get('slug', '')));
    }
}
