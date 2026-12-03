<?php

declare(strict_types=1);

namespace app\common\enum\sys;

use app\common\enum\EnumTrait;

/**
 * 文件来源（sys_file.source 列）
 */
enum SysFileSourceEnum: int
{
    use EnumTrait;

    case ADMIN = 0;
    case USER  = 1;

    /**
     * 来源描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::ADMIN => '后台',
            self::USER  => '用户',
        };
    }
}
