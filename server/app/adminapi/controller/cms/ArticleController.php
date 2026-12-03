<?php

namespace app\adminapi\controller\cms;

use app\common\enum\cms\CmsArticleStatusEnum;
use app\common\enum\YesNoEnum;
use app\common\logic\cms\CmsArticleLogic;
use app\common\validate\cms\CmsArticleValidate;

/**
 * 内容文章控制器
 */
class ArticleController extends \app\BaseController
{
    /**
     * 字典选项：状态、是否（置顶/推荐/允许评论三个开关共用一套是/否）
     */
    public function options()
    {
        return $this->success([
            'status' => CmsArticleStatusEnum::colorOptions(),
            'yes_no' => YesNoEnum::colorOptions(),
        ]);
    }

    /**
     * 文章汇总
     */
    public function stat()
    {
        return $this->success(CmsArticleLogic::stat(), '');
    }

    /**
     * 文章列表
     */
    public function lists()
    {
        $params = (new CmsArticleValidate())->goCheck('lists');
        $result = (new CmsArticleLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 文章详情（含正文）
     */
    public function detail()
    {
        $params = (new CmsArticleValidate())->goCheck('detail');
        $result = CmsArticleLogic::detail($params);

        return $this->success($result, '');
    }

    /**
     * 新增文章
     */
    public function add()
    {
        $params = (new CmsArticleValidate())->post()->goCheck('add');
        $result = CmsArticleLogic::add($params);

        return $this->success($result, '添加成功', 1);
    }

    /**
     * 编辑文章
     */
    public function edit()
    {
        $params = (new CmsArticleValidate())->post()->goCheck('edit');
        CmsArticleLogic::edit($params);

        return $this->success([], '编辑成功', 1);
    }

    /**
     * 删除文章
     */
    public function delete()
    {
        $params = (new CmsArticleValidate())->post()->goCheck('delete');
        CmsArticleLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }

    /**
     * 更新文章字段（标题、排序、状态、置顶、推荐、允许评论、虚拟浏览量）
     */
    public function update()
    {
        $params = (new CmsArticleValidate())->post()->goCheck('update');
        (new CmsArticleLogic())->update($params);

        return $this->success([], '更新成功', 1);
    }
}
