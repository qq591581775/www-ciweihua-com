<?php

declare(strict_types=1);

namespace app\common\enum\sys;

use app\common\enum\EnumTrait;

/**
 * 文件类型（sys_file.type 列）
 */
enum SysFileTypeEnum: int
{
    use EnumTrait;

    case IMAGE = 10;
    case VIDEO = 20;
    case FILE  = 30;

    /**
     * 类型描述
     *
     * @return string
     */
    public function desc(): string
    {
        return match ($this) {
            self::IMAGE => '图片',
            self::VIDEO => '视频',
            self::FILE  => '文件',
        };
    }
}
