<?php

declare(strict_types=1);

namespace app\adminapi\controller\cms;

use app\common\logic\cms\CmsGuestbookLogic;
use app\common\validate\cms\CmsGuestbookValidate;

/**
 * 内容留言板控制器（后台管理）
 */
class GuestbookController extends \app\BaseController
{
    public function stat()
    {
        return $this->success(CmsGuestbookLogic::stat(), '');
    }

    public function lists()
    {
        $params = (new CmsGuestbookValidate())->get()->goCheck('lists');
        return $this->success((new CmsGuestbookLogic())->lists($params));
    }

    public function detail()
    {
        $params = (new CmsGuestbookValidate())->get()->goCheck('detail');
        return $this->success(CmsGuestbookLogic::detail((int) $params['id']), '');
    }

    public function reply()
    {
        $params = (new CmsGuestbookValidate())->post()->goCheck('reply');
        CmsGuestbookLogic::reply($params);
        return $this->success([], '回复成功', 1);
    }

    public function delete()
    {
        $params = (new CmsGuestbookValidate())->post()->goCheck('delete');
        CmsGuestbookLogic::delete($params);
        return $this->success([], '删除成功', 1);
    }
}
