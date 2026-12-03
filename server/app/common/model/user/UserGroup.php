<?php

declare(strict_types=1);

namespace app\common\model\user;

/**
 * 用户分组模型
 *
 * @property int         $id          主键
 * @property string      $name        分组名称
 * @property int         $sort        排序
 * @property int         $status      状态: [1=启用 0=停用]
 * @property string      $remark      备注
 * @property string      $create_time 创建时间
 * @property string      $update_time 更新时间
 */
class UserGroup extends \app\BaseModel
{
}
