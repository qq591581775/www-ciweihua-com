<?php

declare(strict_types=1);

namespace app\common\enum;

/**
 * 通用状态枚举.
 *
 * 定义系统中标准的启用/停用状态，适用于用户、商品、订单等业务场景的状态字段。
 * 枚举值可直接存储于数据库，desc() 方法用于获取对应的中文描述。
 *
 * // 获取状态描述
 * StatusEnum::ENABLED->desc();    // '启用'
 *
 * // 获取所有选项（用于下拉框）
 * StatusEnum::options();          // [1 => '启用', 0 => '禁用']
 *
 * // 获取带配色档位的选项（供后台 el-tag / 下拉统一取字典）
 * StatusEnum::colorOptions();     // [{value,label,color}, ...]
 */
enum StatusEnum: int
{
    use EnumTrait;

    /** 启用（正常/上架/有效） */
    case ENABLED = 1;

    /** 停用（禁用/下架/无效） */
    case DISABLED = 0;

    /**
     * 获取状态对应的中文描述.
     *
     * @return string 状态中文名称
     */
    public function desc(): string
    {
        return match ($this) {
            self::ENABLED  => '启用',
            self::DISABLED => '禁用',
        };
    }

    /**
     * 三端统一配色档位，取值固定为 success/info/primary/warning/error；
     *
     * 只给语义档位不给色值，各端自行映射到主题变量（后台有暗色主题，写死色值会失效）
     *
     * @return string
     */
    public function color(): string
    {
        return match ($this) {
            self::ENABLED  => 'success',
            self::DISABLED => 'info',
        };
    }

    /**
     * 状态选项（[{value,label,color}]），启用在前
     *
     * @return array
     */
    public static function colorOptions(): array
    {
        return array_map(fn (self $case) => [
            'value' => $case->value,
            'label' => $case->desc(),
            'color' => $case->color(),
        ], self::cases());
    }
}
