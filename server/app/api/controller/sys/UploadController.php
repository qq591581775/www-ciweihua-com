<?php

namespace app\api\controller\sys;

use app\BaseController;
use app\common\enum\sys\SysFileSourceEnum;
use app\common\service\storage\UploadService;

class UploadController extends BaseController
{
    /**
     * 上传图片
     */
    public function image()
    {
        try {
            $result = UploadService::image(0, $this->request->userId, SysFileSourceEnum::USER->value);

            return $this->success($result, '上传成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
