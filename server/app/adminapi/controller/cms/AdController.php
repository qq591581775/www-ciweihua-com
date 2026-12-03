<?php

declare(strict_types=1);

namespace app\adminapi\controller\cms;

use app\common\logic\cms\CmsAdLogic;
use app\common\validate\cms\CmsAdValidate;

/**
 * 内容广告控制器
 */
class AdController extends \app\BaseController
{
    public function stat()
    {
        return $this->success(CmsAdLogic::stat(), '');
    }

    public function lists()
    {
        $params = (new CmsAdValidate())->get()->goCheck('lists');
        return $this->success((new CmsAdLogic())->lists($params));
    }

    public function detail()
    {
        $params = (new CmsAdValidate())->get()->goCheck('detail');
        return $this->success(CmsAdLogic::detail((int) $params['id']), '');
    }

    public function add()
    {
        $params = (new CmsAdValidate())->post()->goCheck('add');
        return $this->success(CmsAdLogic::add($params), '添加成功', 1);
    }

    public function edit()
    {
        $params = (new CmsAdValidate())->post()->goCheck('edit');
        CmsAdLogic::edit($params);
        return $this->success([], '编辑成功', 1);
    }

    public function delete()
    {
        $params = (new CmsAdValidate())->post()->goCheck('delete');
        CmsAdLogic::delete($params);
        return $this->success([], '删除成功', 1);
    }

    public function update()
    {
        $params = (new CmsAdValidate())->post()->goCheck('update');
        CmsAdLogic::update($params);
        return $this->success([], '更新成功', 1);
    }
}
