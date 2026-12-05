<?php

declare(strict_types=1);

namespace app\common\model\admin;

use app\BaseModel;
use app\common\enum\admin\AdminMenuTypeEnum;

/**
 * 系统菜单（表名 admin_menu）
 *
 * @property int    $id          主键
 * @property int    $pid         上级菜单
 * @property string $type        权限类型: M=目录，C=菜单，A=按钮
 * @property string $name        菜单名称
 * @property string $icon        菜单图标
 * @property int    $sort        菜单排序
 * @property string $url         页面路径（与前端路由、views 目录一致，如 admin/admin/index）
 * @property string $perms       接口权限（控制器/动作，如 admin.menu/lists），鉴权与按钮权限用
 * @property int    $is_show     是否显示: 0=隐藏, 1=显示
 * @property string $create_time 创建时间
 * @property string $update_time 更新时间
 */
class AdminMenu extends BaseModel
{
    /**
     * 类型描述
     *
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getTypeDescAttr(mixed $value = null, array $data = []): string
    {
        return AdminMenuTypeEnum::tryFrom($data['type'])?->desc() ?? '';
    }

    /**
     * 类型配色档位
     *
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getTypeColorAttr(mixed $value = null, array $data = []): string
    {
        return AdminMenuTypeEnum::tryFrom($data['type'])?->color() ?? 'info';
    }
}
