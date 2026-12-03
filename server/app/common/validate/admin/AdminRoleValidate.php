<?php

declare(strict_types=1);

namespace app\common\validate\admin;

use app\BaseValidate;
use app\common\model\admin\AdminRole;
use app\common\model\admin\AdminRoleMap;

/**
 * 角色验证器
 */
class AdminRoleValidate extends BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'         => 'require|checkRole',
        'name'       => 'require|max:64|unique:' . AdminRole::class . ',name',
        'pid'        => 'require|integer|egt:0|checkPid',
        'status'     => 'require|in:0,1',
        'menu_id'    => 'array',
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'      => '请选择角色',
        'name.require'    => '请输入角色名称',
        'name.max'        => '角色名称最长为16个字符',
        'name.unique'     => '角色名称已存在',
        'pid.require'     => '请选择上级角色',
        'pid.integer'     => '上级角色格式错误',
        'pid.egt'         => '上级角色格式错误',
        'status.require'  => '请选择状态',
        'status.in'       => '状态不正确',
        'menu_id.array'   => '权限格式错误',
    ];

    /**
     * 列表场景：name/desc 只是模糊查询的关键字，必填、唯一、长度都是添加/编辑的口径
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only([
            'id', 'name', 'desc', 'keyword', 'create_time_start', 'create_time_end',
            'page_no', 'page_size', 'sort_field', 'sort_order',
        ])
            ->remove('id', 'require|checkRole')
            ->remove('name', 'require|max|unique')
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
        return $this->only(['name', 'pid', 'status', 'menu_id']);
    }

    /**
     * 编辑场景
     *
     * @return self
     */
    public function sceneEdit(): self
    {
        return $this->only(['id', 'name', 'pid', 'status', 'menu_id']);
    }

    /**
     * 删除场景
     *
     * @return self
     */
    public function sceneDel(): self
    {
        return $this->only(['id'])
            ->append('id', 'checkAdmin')
        ;
    }

    /**
     * 验证角色是否存在
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkRole(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        if (!AdminRole::find($value)) {
            return '角色不存在';
        }

        return true;
    }

    /**
     * 验证角色是否被使用
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkAdmin(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        if (AdminRoleMap::where(['role_id' => $value])->find()) {
            return '有管理员在使用该角色，不允许删除';
        }

        return true;
    }

    /**
     * 验证上级角色是否合法（不能选自己或自己的子级）
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkPid(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        if (empty($value)) {
            return true;
        }

        // 上级角色必须存在
        if (!AdminRole::find($value)) {
            return '上级角色不存在';
        }

        // 编辑时不能选自己
        if (!empty($data['id']) && (int) $data['id'] === (int) $value) {
            return '上级角色不能是自身';
        }

        // 不能选自己的子级作为上级（防止循环引用）
        $currentId = (int) ($data['id'] ?? 0);
        if ($currentId > 0) {
            $childIds = $this->getChildRoleIds($currentId);
            if (in_array((int) $value, $childIds)) {
                return '上级角色不能是自己的下级';
            }
        }

        return true;
    }

    /**
     * 递归获取角色的所有子级 ID
     *
     * @param int $roleId
     * @return array
     */
    private function getChildRoleIds(int $roleId): array
    {
        $result = [];
        $children = AdminRole::where('pid', $roleId)->column('id');

        foreach ($children as $childId) {
            $result[] = $childId;
            $result = array_merge($result, $this->getChildRoleIds($childId));
        }

        return $result;
    }
}
