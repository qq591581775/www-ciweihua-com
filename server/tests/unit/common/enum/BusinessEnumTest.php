<?php

declare(strict_types=1);

namespace tests\unit\common\enum;

use app\common\enum\CodeEnum;
use app\common\enum\sys\SendStatusEnum;
use app\common\enum\sys\SmsSceneEnum;
use app\common\enum\user\UserLogTypeEnum;
use PHPUnit\Framework\TestCase;

/**
 * 业务枚举单元测试（批量）
 *
 * 这些枚举都是纯函数：desc() 只读自身 case，color()/colorOptions() 派生配色。
 * 逐个枚举断言三件套自洽：
 *   - options() 的 value→desc 映射与 cases() 完全一致（含 value 唯一性）
 *   - colorOptions()（若存在）的 value/label/color 与 desc/color 一致
 *   - 没有 case 落空（desc 非空，color 落入固定档位）
 * 一次性覆盖 CodeEnum / sys / user 多组 0% 枚举。
 */
class BusinessEnumTest extends TestCase
{
    /**
     * 校验单个枚举的三件套自洽
     *
     * @param class-string $enumClass 枚举类名
     */
    private function assertEnumConsistent(string $enumClass): void
    {
        $cases = $enumClass::cases();
        self::assertNotEmpty($cases, "$enumClass 不应为空枚举");

        $values = [];
        foreach ($cases as $case) {
            $desc = $case->desc();
            self::assertNotSame('', $desc, "$enumClass::{$case->name} 的描述不能为空");
            $values[] = $case->value;
        }

        // Backed 枚举 value 必须唯一
        self::assertCount(count($values), array_unique($values), "$enumClass 存在重复 value");

        // options() 的 value→desc 映射必须与 cases() 一致
        $options = $enumClass::options();
        self::assertCount(count($cases), $options, "$enumClass options() 数量不一致");
        foreach ($cases as $case) {
            self::assertSame(
                $case->desc(),
                $options[$case->value],
                "$enumClass options()[{$case->value}] 与 desc() 不一致"
            );
        }

        // 若有 color() + colorOptions()，校验配色档位与选项结构
        if (method_exists($enumClass, 'color') && method_exists($enumClass, 'colorOptions')) {
            $validColors = ['success', 'info', 'primary', 'warning', 'error', 'danger'];
            $colorOptions = $enumClass::colorOptions();
            self::assertCount(count($cases), $colorOptions, "$enumClass colorOptions() 数量不一致");
            foreach ($cases as $case) {
                $color = $case->color();
                self::assertContains($color, $validColors, "$enumClass::{$case->name} color() 落入了非法档位");
                // 找到对应选项并核对
                $matched = false;
                foreach ($colorOptions as $opt) {
                    if ($opt['value'] === $case->value) {
                        self::assertSame($case->desc(), $opt['label'], "$enumClass colorOptions label 不一致");
                        self::assertSame($color, $opt['color'], "$enumClass colorOptions color 不一致");
                        $matched = true;
                        break;
                    }
                }
                self::assertTrue($matched, "$enumClass colorOptions() 缺少 case {$case->name}");
            }
        }
    }

    /**
     * CodeEnum：全局业务码
     */
    public function testCodeEnum(): void
    {
        $this->assertEnumConsistent(CodeEnum::class);
    }

    /**
     * 系统相关枚举：发送状态 / 短信场景 / 插件状态
     */
    public function testSysEnums(): void
    {
        $this->assertEnumConsistent(SendStatusEnum::class);
        $this->assertEnumConsistent(SmsSceneEnum::class);
    }

    /**
     * 用户日志类型
     */
    public function testUserEnums(): void
    {
        $this->assertEnumConsistent(UserLogTypeEnum::class);
    }

}
