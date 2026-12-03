<?php

declare(strict_types=1);

namespace app\adminapi\controller\cms;

use app\common\logic\cms\CmsNavLogic;
use app\common\validate\cms\CmsNavValidate;

/**
 * 站点导航控制器
 */
class NavController extends \app\BaseController
{
    public function stat()
    {
        return $this->success(CmsNavLogic::stat(), '');
    }

    public function lists()
    {
        $params = (new CmsNavValidate())->get()->goCheck('lists');
        return $this->success((new CmsNavLogic())->lists($params));
    }

    public function detail()
    {
        $params = (new CmsNavValidate())->get()->goCheck('detail');
        return $this->success(CmsNavLogic::detail((int) $params['id']), '');
    }

    public function add()
    {
        $params = (new CmsNavValidate())->post()->goCheck('add');
        return $this->success(CmsNavLogic::add($params), '添加成功', 1);
    }

    public function edit()
    {
        $params = (new CmsNavValidate())->post()->goCheck('edit');
        CmsNavLogic::edit($params);
        return $this->success([], '编辑成功', 1);
    }

    public function delete()
    {
        $params = (new CmsNavValidate())->post()->goCheck('delete');
        CmsNavLogic::delete($params);
        return $this->success([], '删除成功', 1);
    }

    public function update()
    {
        $params = (new CmsNavValidate())->post()->goCheck('update');
        CmsNavLogic::update($params);
        return $this->success([], '更新成功', 1);
    }
}
