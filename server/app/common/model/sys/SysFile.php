<?php

declare(strict_types=1);

namespace app\common\model\sys;

/**
 * 文件模型
 *
 * @property int         $id          主键ID
 * @property int         $cid         类目ID
 * @property int         $source_id   上传者id
 * @property int         $source      来源类型[0-后台,1-用户]
 * @property int         $type        类型[10=图片, 20=视频]
 * @property string      $name        文件名称
 * @property string      $uri         文件路径
 * @property string      $create_time 创建时间
 * @property string      $update_time 更新时间
 */
class SysFile extends \app\BaseModel
{
}
