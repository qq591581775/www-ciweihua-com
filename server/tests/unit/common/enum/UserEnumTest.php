<?php

declare(strict_types=1);

namespace tests\unit\common\enum;

use app\common\enum\user\UserIdentityStatusEnum;
use app\common\enum\user\UserSexEnum;
use PHPUnit\Framework\TestCase;

/**
 * 用户 / 通知枚举单元测试
 *
 * 这些枚举都是纯函数：desc() / color() / colorOptions() 只读自身 case，
 * 不连库。逐 case 断言描述、配色与选项结构，防止文案漂移。
 */
class UserEnumTest extends TestCase
{
    /**
     * 性别枚举：描述与配色
     */
    public function testSexDescriptions(): void
    {
        self::assertSame('未知', UserSexEnum::OTHER->desc());
        self::assertSame('男', UserSexEnum::MEN->desc());
        self::assertSame('女', UserSexEnum::WOMAN->desc());

        self::assertSame('info', UserSexEnum::OTHER->color());
        self::assertSame('primary', UserSexEnum::MEN->color());
        self::assertSame('error', UserSexEnum::WOMAN->color());
    }

    /**
     * 性别选项结构
     */
    public function testSexColorOptions(): void
    {
        $options = UserSexEnum::colorOptions();

        self::assertSame(
            [
                ['value' => 0, 'label' => '未知', 'color' => 'info'],
                ['value' => 1, 'label' => '男', 'color' => 'primary'],
                ['value' => 2, 'label' => '女', 'color' => 'error'],
            ],
            $options
        );
    }
}
