<?php

declare(strict_types=1);

namespace app\common\validate\admin;

use app\BaseValidate;
use app\common\model\admin\AdminMenu;
use app\common\model\admin\AdminRole;

/**
 * 系统菜单
 */
class AdminMenuValidate extends BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'         => 'require',
        'pid'        => 'require|checkPid',
        'type'       => 'require|in:M,C,A',
        'name'       => 'require|length:1,30|checkUniqueName',
        'icon'       => 'max:100',
        'sort'       => 'require|egt:0',
        'url'        => 'max:100',
        'perms'      => 'max:100',
        'is_show'    => 'require|in:0,1',
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'         => '参数缺失',
        'pid.require'        => '请选择上级菜单',
        'type.require'       => '请选择菜单类型',
        'type.in'            => '菜单类型参数值错误',
        'name.require'       => '请填写菜单名称',
        'name.length'        => '菜单名称长度需为1~30个字符',
        'icon.max'           => '图标名称不能超过100个字符',
        'sort.require'       => '请填写排序',
        'sort.egt'           => '排序值需大于或等于0',
        'url.max'            => '页面路径不能超过100个字符',
        'perms.max'          => '接口权限不能超过100个字符',
        'is_show.require'    => '请选择状态',
        'is_show.in'         => '状态参数值错误',
    ];

    /**
     * 列表场景：name/url 只是模糊查询的关键字，必填与重名是添加/编辑的口径
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only([
            'name', 'type', 'url', 'perms', 'keyword',
            'update_time_start', 'update_time_end', 'page_no', 'page_size',
        ])
            ->remove('name', 'require|length|checkUniqueName')
            ->remove('type', 'require')
            ->append('keyword', 'max:64')
        ;
    }

    /**
     * 添加场景
     *
     * @return self
     */
    public function sceneAdd(): self
    {
        return $this->remove('id', true);
    }

    /**
     * 详情场景
     *
     * @return self
     */
    public function sceneDetail(): self
    {
        return $this->only(['id']);
    }

    /**
     * 删除场景
     *
     * @return self
     */
    public function sceneDelete(): self
    {
        return $this->only(['id'])
            ->append('id', 'checkAbleDelete')
        ;
    }

    /**
     * 校验菜单名称是否已存在
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    protected function checkUniqueName(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        if ('M' != $data['type']) {
            return true;
        }
        $where[] = ['type', '=', $data['type']];
        $where[] = ['name', '=', $data['name']];

        if (!empty($data['id'])) {
            $where[] = ['id', '<>', $data['id']];
        }

        $check = AdminMenu::where($where)->findOrEmpty();

        if (!$check->isEmpty()) {
            return '菜单名称已存在';
        }

        return true;
    }

    /**
     * 是否有子级菜单
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    protected function checkAbleDelete(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        $hasChild = AdminMenu::where(['pid' => $value])->findOrEmpty();
        if (!$hasChild->isEmpty()) {
            return '存在子菜单,不允许删除';
        }

        // 已绑定角色菜单不可以删除
        $isBindRole = AdminRole::hasWhere('menuMap', ['menu_id' => $value])->findOrEmpty();
        if (!$isBindRole->isEmpty()) {
            return '已分配菜单不可删除';
        }

        return true;
    }

    /**
     * 校验上级
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    protected function checkPid(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        if (!empty($data['id']) && $data['id'] == $value) {
            return '上级菜单不能选择自己';
        }

        return true;
    }
}
