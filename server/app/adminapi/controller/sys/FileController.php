<?php

namespace app\adminapi\controller\sys;

use app\common\validate\sys\SysFileCateValidate;
use app\common\validate\sys\SysFileValidate;
use app\BaseController;
use app\common\logic\sys\SysFileCateLogic;
use app\common\logic\sys\SysFileLogic;

/*文件管理
 * @package app\adminapi\controller
 */
class FileController extends BaseController
{
    /**
     * 文件列表
     */
    public function lists()
    {
        $params = $this->request->get();
        $result = (new SysFileLogic())->lists($params);

        return $this->success($result);
    }

    /**
     * 文件移动成功
     */
    public function move()
    {
        $params = (new SysFileValidate())->post()->goCheck('move');
        SysFileLogic::move($params);

        return $this->success([], '移动成功', 1);
    }

    /**
     * 重命名文件
     */
    public function rename()
    {
        $params = (new SysFileValidate())->post()->goCheck('rename');
        SysFileLogic::rename($params);

        return $this->success([], '重命名成功', 1);
    }

    /**
     * 删除文件
     */
    public function delete()
    {
        $params = (new SysFileValidate())->post()->goCheck('delete');
        SysFileLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }

    /**
     * 分类列表
     */
    public function listCate()
    {
        $params = $this->request->get();
        $result = SysFileCateLogic::lists($params);

        return $this->success($result);
    }

    /**
     * 添加文件分类
     */
    public function addCate()
    {
        $params = (new SysFileCateValidate())->post()->goCheck('add');
        SysFileCateLogic::add($params);

        return $this->success([], '添加成功', 1);
    }

    /**
     * 编辑文件分类
     */
    public function editCate()
    {
        $params = (new SysFileCateValidate())->post()->goCheck('edit');
        SysFileCateLogic::edit($params);

        return $this->success([], '编辑成功', 1);
    }

    /**
     * 删除文件分类
     */
    public function delCate()
    {
        $params = (new SysFileCateValidate())->post()->goCheck('delete');
        SysFileCateLogic::delete($params);

        return $this->success([], '删除成功', 1);
    }

    /**
     * 上传图片（原 UploadController::image）.
     */
    public function image()
    {
        $cid = (int) $this->request->post('cid', 0);

        $result = SysFileLogic::image($cid);

        return $this->success($result, '上传成功');
    }

    /**
     * 上传视频（原 UploadController::video）.
     */
    public function video()
    {
        $cid = (int) $this->request->post('cid', 0);

        $result = SysFileLogic::video($cid);

        return $this->success($result, '上传成功');
    }

    /**
     * 上传文件（原 UploadController::file）.
     */
    public function file()
    {
        $cid = (int) $this->request->post('cid', 0);

        $result = SysFileLogic::file($cid);

        return $this->success($result, '上传成功');
    }
}
