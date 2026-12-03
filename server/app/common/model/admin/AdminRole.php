<?php

declare(strict_types=1);

namespace app\common\model\admin;

use app\BaseModel;

/**
 * 角色模型（表名 admin_role）
 *
 * @property int    $id          主键
 * @property string $name        名称
 * @property string $desc        描述
 * @property int    $pid         上级角色ID（0=顶级）
 * @property int    $status      状态：0-禁用；1-启用
 * @property string $create_time 创建时间
 * @property string $update_time 更新时间
 */
class AdminRole extends BaseModel
{
    /**
     * 角色与菜单关联关系
     */
    public function menuMap()
    {
        return $this->hasMany(AdminMenuMap::class, 'role_id');
    }

    /**
     * 父级角色
     */
    public function parent()
    {
        return $this->belongsTo(AdminRole::class, 'pid');
    }

    /**
     * 子级角色
     */
    public function children()
    {
        return $this->hasMany(AdminRole::class, 'pid');
    }
}
