<?php

declare(strict_types=1);

namespace app\common\model\admin;

use app\BaseModel;

/**
 * 角色与菜单权限关系（表名 admin_menu_map）
 *
 * @property int $role_id 角色ID
 * @property int $menu_id 菜单ID
 */
class AdminMenuMap extends BaseModel
{
}
