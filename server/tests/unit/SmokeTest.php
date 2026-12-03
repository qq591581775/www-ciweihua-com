<?php

declare(strict_types=1);

namespace tests\unit;

use tests\TestCase;

/**
 * 冒烟测试：验证 PHPUnit 与 ThinkPHP 应用初始化正常
 */
class SmokeTest extends TestCase
{
    public function testFrameworkLoaded(): void
    {
        $this->assertTrue(class_exists(\think\App::class));
    }

    public function testDatabaseConnected(): void
    {
        $result = \think\facade\Db::query('SELECT 1 AS val');
        $this->assertSame(1, $result[0]['val']);
    }
}
