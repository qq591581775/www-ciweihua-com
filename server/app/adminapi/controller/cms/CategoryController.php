<?php

namespace app\adminapi\controller\cms;

use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\enum\cms\CmsStatusEnum;
use app\common\logic\cms\CmsCategoryLogic;
use app\common\validate\cms\CmsCategoryValidate;

/**
 * 内容栏目控制器
 */
class CategoryController extends \app\BaseController
{
    /**
     * 字典选项：栏目类型、状态（含三端统一配色档位）
     */
    public function options()
    {
        return $this->success([
            'type'   => CmsCategoryTypeEnum::colorOptions(),
            'status' => CmsStatusEnum::colorOptions(),
        ]);
    }

    /**
     * 栏目汇总
     */
    public function stat()
    {
        return $this->success(CmsCategoryLogic::stat(), '');
    }

    /**
     * 栏目列表（树形）
     */
    public function lists()
    {
        $params = (new CmsCategoryValidate())->goCheck('lists');
        $result = (new CmsCategoryLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 栏目详情
     */
    public function detail()
    {
        $params = (new CmsCategoryValidate())->goCheck('detail');
        $result = CmsCategoryLogic::detail($params);

        return $this->success($result, '');
    }

    /**
     * 新增栏目
     */
    public function add()
    {
        $params = (new CmsCategoryValidate())->post()->goCheck('add');
        $result = CmsCategoryLogic::add($params);

        return $this->success($result, '添加成功', 1);
    }

    /**
     * 编辑栏目
     */
    public function edit()
    {
        $params = (new CmsCategoryValidate())->post()->goCheck('edit');
        CmsCategoryLogic::edit($params);

        return $this->success([], '编辑成功', 1);
    }

    /**
     * 删除栏目
     */
    public function delete()
    {
        $params = (new CmsCategoryValidate())->post()->goCheck('delete');
        CmsCategoryLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }

    /**
     * 更新栏目字段（名称、排序、状态、备注）
     */
    public function update()
    {
        $params = (new CmsCategoryValidate())->post()->goCheck('update');
        (new CmsCategoryLogic())->update($params);

        return $this->success([], '更新成功', 1);
    }

    /**
     * 栏目选择树（文章表单与栏目筛选用，隐藏栏目也返回并置灰）
     */
    public function tree()
    {
        return $this->success(CmsCategoryLogic::tree(), '');
    }
}
