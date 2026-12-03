<?php

namespace app\adminapi\controller\cms;

use app\common\enum\cms\CmsAuditStatusEnum;
use app\common\logic\cms\CmsCommentLogic;
use app\common\validate\cms\CmsCommentValidate;

/**
 * 内容评论控制器
 *
 * 后台只有查询、审核与删除：评论由登录用户在文章下发，平台不代写。
 */
class CommentController extends \app\BaseController
{
    /**
     * 字典选项：审核状态（含三端统一配色档位）
     */
    public function options()
    {
        return $this->success([
            'audit_status' => CmsAuditStatusEnum::colorOptions(),
        ]);
    }

    /**
     * 评论列表
     */
    public function lists()
    {
        $params = (new CmsCommentValidate())->goCheck('lists');
        $result = (new CmsCommentLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 评论详情
     */
    public function detail()
    {
        $params = (new CmsCommentValidate())->goCheck('detail');
        $result = CmsCommentLogic::detail($params);

        return $this->success($result, '');
    }

    /**
     * 审核评论
     */
    public function audit()
    {
        $params = (new CmsCommentValidate())->post()->goCheck('audit');
        CmsCommentLogic::audit($params);

        return $this->success([], '审核完成', 1);
    }

    /**
     * 删除评论
     */
    public function delete()
    {
        $params = (new CmsCommentValidate())->post()->goCheck('delete');
        CmsCommentLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }
}
