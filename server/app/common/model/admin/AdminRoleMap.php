<?php

declare(strict_types=1);

namespace app\common\model\admin;

use app\BaseModel;

/**
 * 管理员角色关联表模型（表名 admin_role_map）
 *
 * @property int $admin_id 管理员id
 * @property int $role_id  角色id
 */
class AdminRoleMap extends BaseModel
{
    /**
     * 删除用户关联角色
     *
     * @param int $adminId
     * @return int
     */
    public function delByUserId(int $adminId = 0): int
    {
        return self::where(['admin_id' => $adminId])->delete();
    }
}
