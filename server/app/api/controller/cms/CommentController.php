<?php

declare(strict_types=1);

namespace app\api\controller\cms;

use app\BaseController;
use app\common\logic\cms\CmsCommentLogic;
use app\common\validate\cms\CmsCommentValidate;

/**
 * 内容评论（前台：已审核评论只读 + 登录用户发表）
 */
class CommentController extends BaseController
{
    protected array $noNeedLogin = ['lists'];
    /**
     * 一篇文章的评论（只出已通过审核的，按时间倒序分页）
     */
    public function lists()
    {
        return $this->success((new CmsCommentLogic())->frontLists($this->request->get()));
    }

    /**
     * 发表评论（归属取登录态；提交后进审核队列，通过才在前台展示）
     */
    public function add()
    {
        $params = (new CmsCommentValidate())->post()->goCheck('frontAdd');
        $result = CmsCommentLogic::frontAdd((int) $this->request->userId, $params);

        return $this->success($result, '评论已提交，审核通过后展示', 1);
    }
}
