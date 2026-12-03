<?php

declare(strict_types=1);

namespace app\adminapi\controller\cms;

use app\common\logic\cms\CmsLinkLogic;
use app\common\validate\cms\CmsLinkValidate;

/**
 * 内容友情链接控制器
 */
class LinkController extends \app\BaseController
{
    public function stat()
    {
        return $this->success(CmsLinkLogic::stat(), '');
    }

    public function lists()
    {
        $params = (new CmsLinkValidate())->get()->goCheck('lists');
        return $this->success((new CmsLinkLogic())->lists($params));
    }

    public function detail()
    {
        $params = (new CmsLinkValidate())->get()->goCheck('detail');
        return $this->success(CmsLinkLogic::detail((int) $params['id']), '');
    }

    public function add()
    {
        $params = (new CmsLinkValidate())->post()->goCheck('add');
        return $this->success(CmsLinkLogic::add($params), '添加成功', 1);
    }

    public function edit()
    {
        $params = (new CmsLinkValidate())->post()->goCheck('edit');
        CmsLinkLogic::edit($params);
        return $this->success([], '编辑成功', 1);
    }

    public function delete()
    {
        $params = (new CmsLinkValidate())->post()->goCheck('delete');
        CmsLinkLogic::delete($params);
        return $this->success([], '删除成功', 1);
    }

    public function update()
    {
        $params = (new CmsLinkValidate())->post()->goCheck('update');
        CmsLinkLogic::update($params);
        return $this->success([], '更新成功', 1);
    }
}
