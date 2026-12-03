<?php

declare(strict_types=1);

namespace app\common\model\sys;

/**
 * 系统配置模型
 *
 * @property int         $id          主键
 * @property string      $group       配置分组标识(如 storage/website/sms)
 * @property string      $name        配置名称
 * @property string      $value       配置值
 * @property string      $type        值类型(text/file/html/int/array/json/bool)
 * @property string      $title       配置标题
 * @property string      $create_time 创建时间
 * @property string      $update_time 更新时间
 */
class SysConfig extends \app\BaseModel
{
}
