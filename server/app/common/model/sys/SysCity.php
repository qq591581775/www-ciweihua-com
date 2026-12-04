<?php

declare(strict_types=1);

namespace app\common\model\sys;

/**
 * 行政区划
 *
 * @property int    $id       主键
 * @property int    $pid      上级行政区ID
 * @property string $name     名称
 * @property string $code     行政区划代码
 * @property int    $level    层级：1-省 2-市 3-区县 4-街道
 * @property int    $is_hot   是否热门
 * @property int    $sort     排序
 * @property int    $status   状态
 */
class SysCity extends \app\BaseModel
{
    /**
     * 层级描述
     */
    public function getLevelDescAttr(mixed $value = null, array $data = []): string
    {
        return match ((int) ($data['level'] ?? 1)) {
            2       => '市',
            3       => '区县',
            4       => '街道',
            default => '省',
        };
    }
}
