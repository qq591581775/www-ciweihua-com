<?php

declare(strict_types=1);

namespace tests;

use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use think\facade\Db;

/**
 * 单元测试基类
 *
 * 每个测试方法开启事务，结束后回滚，保证测试数据不污染数据库
 */
abstract class TestCase extends PHPUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Db::startTrans();
    }

    protected function tearDown(): void
    {
        Db::rollback();
        parent::tearDown();
    }
}
