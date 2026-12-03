<?php

declare(strict_types=1);

namespace app\common\model\sys;

/**
 * 文件分类模型
 *
 * @property int    $id          主键ID
 * @property int    $pid         父级ID
 * @property int    $type        类型[10=图片，20=视频，30=文件]
 * @property string $name        分类名称
 * @property string $create_time 创建时间
 * @property string $update_time 更新时间
 */
class SysFileCate extends \app\BaseModel
{
}
