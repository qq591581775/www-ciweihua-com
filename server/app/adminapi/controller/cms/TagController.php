<?php

declare(strict_types=1);

namespace app\adminapi\controller\cms;

use app\common\logic\cms\CmsTagLogic;
use app\common\validate\cms\CmsTagValidate;

/**
 * 内容标签控制器
 */
class TagController extends \app\BaseController
{
    /**
     * 标签汇总
     */
    public function stat()
    {
        return $this->success(CmsTagLogic::stat(), '');
    }

    /**
     * 标签列表
     */
    public function lists()
    {
        $params = (new CmsTagValidate())->get()->goCheck('lists');
        $result = (new CmsTagLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 全部可用标签（下拉）
     */
    public function all()
    {
        return $this->success(CmsTagLogic::all(), '');
    }

    /**
     * 标签详情
     */
    public function detail()
    {
        $params = (new CmsTagValidate())->get()->goCheck('detail');
        $result = CmsTagLogic::detail((int) $params['id']);

        return $this->success($result, '');
    }

    /**
     * 新增标签
     */
    public function add()
    {
        $params = (new CmsTagValidate())->post()->goCheck('add');
        $result = CmsTagLogic::add($params);

        return $this->success($result, '添加成功', 1);
    }

    /**
     * 编辑标签
     */
    public function edit()
    {
        $params = (new CmsTagValidate())->post()->goCheck('edit');
        CmsTagLogic::edit($params);

        return $this->success([], '编辑成功', 1);
    }

    /**
     * 删除标签
     */
    public function delete()
    {
        $params = (new CmsTagValidate())->post()->goCheck('delete');
        CmsTagLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }

    /**
     * 单字段更新
     */
    public function update()
    {
        $params = (new CmsTagValidate())->post()->goCheck('update');
        CmsTagLogic::update($params);

        return $this->success([], '更新成功', 1);
    }
}
