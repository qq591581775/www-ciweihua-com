<?php

declare(strict_types=1);

namespace app\common\model\user;

/**
 * 用户分组关联模型（user_group_map）
 *
 * @property int    $id          主键
 * @property int    $user_id     用户ID
 * @property int    $group_id    分组ID
 * @property string $create_time 创建时间
 * @property string $update_time 更新时间
 */
class UserGroupMap extends \app\BaseModel
{
}
