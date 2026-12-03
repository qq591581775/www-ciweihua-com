<?php

declare(strict_types=1);

namespace app\adminapi\controller\cms;

use app\common\logic\cms\CmsAdPositionLogic;
use app\common\validate\cms\CmsAdPositionValidate;

/**
 * 内容广告位控制器
 */
class AdPositionController extends \app\BaseController
{
    public function stat()
    {
        return $this->success(CmsAdPositionLogic::stat(), '');
    }

    public function lists()
    {
        $params = (new CmsAdPositionValidate())->get()->goCheck('lists');
        return $this->success((new CmsAdPositionLogic())->lists($params));
    }

    public function all()
    {
        return $this->success(CmsAdPositionLogic::all(), '');
    }

    public function detail()
    {
        $params = (new CmsAdPositionValidate())->get()->goCheck('detail');
        return $this->success(CmsAdPositionLogic::detail((int) $params['id']), '');
    }

    public function add()
    {
        $params = (new CmsAdPositionValidate())->post()->goCheck('add');
        return $this->success(CmsAdPositionLogic::add($params), '添加成功', 1);
    }

    public function edit()
    {
        $params = (new CmsAdPositionValidate())->post()->goCheck('edit');
        CmsAdPositionLogic::edit($params);
        return $this->success([], '编辑成功', 1);
    }

    public function delete()
    {
        $params = (new CmsAdPositionValidate())->post()->goCheck('delete');
        CmsAdPositionLogic::delete($params);
        return $this->success([], '删除成功', 1);
    }
}
