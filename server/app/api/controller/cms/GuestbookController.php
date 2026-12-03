<?php

declare(strict_types=1);

namespace app\api\controller\cms;

use app\common\logic\cms\CmsGuestbookLogic;
use app\common\validate\cms\CmsGuestbookValidate;

/**
 * 内容留言板前台控制器（免登录提交）
 */
class GuestbookController extends \app\BaseController
{
    protected array $noNeedLogin = ['lists', 'add'];

    /**
     * 留言墙（只回姓名、内容与官方回复，不下发联系方式）
     *
     * @return mixed
     */
    public function lists()
    {
        return $this->success((new CmsGuestbookLogic())->frontLists($this->request->get()));
    }

    /**
     * 提交留言
     *
     * @return mixed
     */
    public function add()
    {
        $params = (new CmsGuestbookValidate())->post()->goCheck('add');
        return $this->success(CmsGuestbookLogic::add($params), '提交成功', 1);
    }
}
