<?php

declare(strict_types=1);

namespace tests\unit\common\enum;

use app\common\enum\cms\CmsCategoryTypeEnum;
use PHPUnit\Framework\TestCase;

/**
 * CMS 栏目类型枚举测试：只接受英文取值，不再兼容旧数字。
 */
class CmsCategoryTypeEnumTest extends TestCase
{
    public function testFromValueAcceptsEnglishValues(): void
    {
        foreach (CmsCategoryTypeEnum::cases() as $case) {
            self::assertSame($case, CmsCategoryTypeEnum::fromValue($case->value));
        }
    }

    public function testFromValueNormalizesWhitespaceAndCase(): void
    {
        self::assertSame(CmsCategoryTypeEnum::PRODUCT, CmsCategoryTypeEnum::fromValue(' PRODUCT '));
        self::assertSame(CmsCategoryTypeEnum::AGREEMENT, CmsCategoryTypeEnum::fromValue('Agreement'));
    }

    public function testFromValueRejectsLegacyNumbers(): void
    {
        foreach (range(1, 8) as $legacy) {
            self::assertNull(CmsCategoryTypeEnum::fromValue((string) $legacy));
            self::assertNull(CmsCategoryTypeEnum::fromValue($legacy));
        }
    }

    public function testFromValueRejectsEmptyAndUnknownValues(): void
    {
        self::assertNull(CmsCategoryTypeEnum::fromValue(''));
        self::assertNull(CmsCategoryTypeEnum::fromValue(null));
        self::assertNull(CmsCategoryTypeEnum::fromValue('unknown'));
    }
}
