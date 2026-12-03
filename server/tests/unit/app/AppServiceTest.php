<?php

declare(strict_types=1);

namespace tests\unit\app;

use app\AppService;
use tests\TestCase;

/**
 * app/AppService.php 测试
 *
 * 覆盖：register 空实现无副作用、boot 注册 sys_config 进 config()。
 */
class AppServiceTest extends TestCase
{
    /**
     * 构造服务实例
     */
    private function makeService(): AppService
    {
        return new AppService(app());
    }

    /**
     * register：空实现，直接调用不抛异常
     */
    public function testRegister(): void
    {
        $this->makeService()->register();

        $this->assertTrue(true);
    }

    /**
     * boot：把 sys_config 注册进 config()，配置可读取
     */
    public function testBoot(): void
    {
        $this->makeService()->boot();

        // registerConfig 把 sys_config 全表注册进 config()，站点名称应有值
        $this->assertNotEmpty(config('site.name'));
    }
}
