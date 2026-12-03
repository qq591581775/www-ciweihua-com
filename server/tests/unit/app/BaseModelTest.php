<?php

declare(strict_types=1);

namespace tests\unit\app;

use app\common\enum\StatusEnum;
use app\common\logic\sys\SysFileLogic;
use app\common\model\sys\SysFile;
use think\facade\Config;
use tests\TestCase;

/**
 * app/BaseModel.php 测试
 *
 * 覆盖：getImageDescAttr 图片地址补全、getStatusDescAttr 状态描述。
 * 用未覆盖这两个方法的 SysFile 承载调用，直接验证基类实现。
 */
class BaseModelTest extends TestCase
{
    /**
     * 构造可用的模型实例
     */
    private function makeModel(): SysFile
    {
        return new SysFile();
    }

    /**
     * getImageDescAttr：无 image 返回空串
     */
    public function testImageDescEmpty(): void
    {
        $this->assertSame('', $this->makeModel()->getImageDescAttr(null, []));
    }

    /**
     * getImageDescAttr：补全文件地址，与 SysFileLogic::getFileUrl 一致
     */
    public function testImageDescLocal(): void
    {
        Config::set(['default' => 'local'], 'storage');

        $this->assertSame(
            SysFileLogic::getFileUrl('uploads/a.png'),
            $this->makeModel()->getImageDescAttr(null, ['image' => 'uploads/a.png'])
        );
    }

    /**
     * getStatusDescAttr：状态描述
     */
    public function testStatusDesc(): void
    {
        $this->assertSame(
            StatusEnum::ENABLED->desc(),
            $this->makeModel()->getStatusDescAttr(null, ['status' => StatusEnum::ENABLED->value])
        );
    }

    /**
     * getStatusDescAttr：无 status 返回空串
     */
    public function testStatusDescMissing(): void
    {
        $this->assertSame('', $this->makeModel()->getStatusDescAttr(null, []));
    }
}
