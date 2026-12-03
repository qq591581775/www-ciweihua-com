<?php

declare(strict_types=1);

namespace tests\unit\common\service;

/**
 * 阿里云驱动的测试替身（验证 DriverRegistry 能装载带构造器配置的驱动）
 */
class FakeAliyunDriver
{
    public function __construct(public array $config = [])
    {
    }
}
