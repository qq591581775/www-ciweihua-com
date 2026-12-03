<?php

declare(strict_types=1);

namespace app\common\validate\admin;

use app\BaseValidate;
use app\common\enum\TerminalEnum;
use app\common\model\admin\Admin;

/**
 * 管理员验证
 */
class AdminValidate extends BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'               => 'require|checkAdmin',
        'username'         => 'require|length:3,32|regex:username|unique:' . Admin::class,
        'mobile'           => 'checkMobile',
        'email'            => 'checkEmail',
        'nickname'         => 'length:1,16|unique:' . Admin::class,
        'password'         => 'require|length:6,32|edit',
        'role_id'          => 'require',
        'status'           => 'require|in:0,1|checkAbleStatus',
        // 列表排序白名单：只有这些真实列允许进 order()
        'sort_field'       => 'in:id,username,mobile,email,nickname,status,create_time,update_time',
    ];

    protected $regex = [
        'username' => '/^[A-Za-z][A-Za-z0-9_]{2,31}$/',
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'                   => '管理员id不能为空',
        'username.require'             => '用户名不能为空',
        'username.length'              => '用户名长度须在3-32位字符',
        'username.regex'               => '用户名须以字母开头，仅含字母、数字、下划线',
        'username.unique'              => '用户名已存在',
        'username.max'                 => '用户名长度不能超过64个字符',
        'nickname.max'                 => '昵称长度不能超过16个字符',
        'page_no.integer'              => '页码必须为整数',
        'page_no.gt'                   => '页码必须大于0',
        'page_size.integer'            => '每页数量必须为整数',
        'page_size.between'            => '每页数量须在1-100之间',
        'export.in'                    => '导出参数值错误',
        'password.require'             => '密码不能为空',
        'password.length'              => '密码长度须在6-32位字符',
        'nickname.length'              => '昵称须在1-16位字符',
        'nickname.unique'              => '昵称已存在',
        'role_id.require'              => '请选择角色',
        'status.require'               => '请选择状态',
        'status.in'                    => '状态值错误',
        'avatar.require'               => '请选择头像',
        'account.require'              => '请输入用户名/手机号/邮箱',
        'account.length'               => '登录账号长度必须在3-64位之间',
        'terminal.require'             => '请选择终端',
        'terminal.checkTerminal'       => '终端类型错误',
        'sort_field.in'                => '排序字段不正确',
    ];

    /**
     * 列表场景
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only([
            'id', 'username', 'nickname', 'mobile', 'email', 'keyword', 'role_id', 'status',
            'create_time_start', 'create_time_end', 'update_time_start', 'update_time_end',
            'page_no', 'page_size', 'export', 'sort_field', 'sort_order',
        ])
            ->remove('id', 'require|checkAdmin')
            ->remove('username', 'require|length|regex|unique')
            ->remove('nickname', 'require|length|unique')
            ->remove('role_id', 'require')
            ->remove('status', 'require|checkAbleStatus')
            ->remove('mobile', 'checkMobile')
            ->remove('email', 'checkEmail')
            ->append('username', 'max:64')
            ->append('nickname', 'max:16')
            ->append('mobile', 'max:64')
            ->append('email', 'max:64')
            ->append('keyword', 'max:64')
            ->append('role_id', 'checkListRoleId')
            ->append('export', 'in:1,2')
        ;
    }

    /**
     * 添加场景
     *
     * @return self
     */
    public function sceneAdd(): self
    {
        return $this->remove('password', 'require|length|edit')
            ->remove('id', 'require|checkAdmin')
            ->remove('status', 'require|checkAbleStatus')
        ;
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
     * 编辑场景
     *
     * @return self
     */
    public function sceneEdit(): self
    {
        return $this->remove('password', 'require|length')
            ->append('id', 'require|checkAdmin')
            ->remove('role_id', 'require')
            ->append('role_id', 'checkRole')
        ;
    }

    /**
     * 登录场景
     *
     * @return self
     */
    public function sceneLogin(): self
    {
        return $this->only(['account', 'password', 'terminal'])
            ->replace('password', 'require|length:6,32')
            ->append('account', 'require|length:3,64')
            ->append('terminal', 'require|checkTerminal')
        ;
    }

    /**
     * 编辑当前登录管理员场景
     *
     * @return self
     */
    public function sceneEditSelf(): self
    {
        return $this->only([
            'nickname', 'avatar', 'mobile', 'email',
            'password', 'password_confirm', 'password_old', 'admin_id',
        ])
            ->replace('nickname', 'require|length:1,16')
            ->append('avatar', 'require')
            ->replace('password', 'length:6,32|checkSelfPassword')
        ;
    }

    /**
     * 删除场景
     *
     * @return self
     */
    public function sceneDelete(): self
    {
        return $this->only(['id'])
            ->replace('id', 'require|checkAdminIds')
        ;
    }

    /**
     * 批量校验管理员 ID（兼容单个与数组）
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkAdminIds(mixed $value = null): bool|string
    {
        $ids = is_array($value) ? $value : [$value];
        if (empty($ids)) {
            return '请选择管理员';
        }
        foreach ($ids as $id) {
            $admin = Admin::findOrEmpty($id);
            if ($admin->isEmpty()) {
                return '管理员不存在';
            }
        }

        return true;
    }

    /**
     * 编辑情况下，检查是否填密码
     *
     * @param mixed $value
     * @param mixed $rule
     * @param mixed $data
     */
    public function edit($value, $rule, $data)
    {
        if (empty($data['password'])) {
            return true;
        }
        $len = strlen($value);
        if ($len < 6 || $len > 32) {
            return '密码长度须在6-32位字符';
        }

        return true;
    }

    /**
     * 编辑自己时校验当前密码
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkSelfPassword(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        if (empty($data['password_old'])) {
            return '请填写当前密码';
        }

        $admin = Admin::findOrEmpty((int) ($data['admin_id'] ?? 0));
        if (!verify_password((string) $data['password_old'], (string) ($admin['password'] ?? ''))) {
            return '当前密码错误';
        }

        return true;
    }

    /**
     * 检查指定管理员是否存在
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkAdmin(mixed $value = null): bool|string
    {
        $admin = Admin::findOrEmpty($value);
        if ($admin->isEmpty()) {
            return '管理员不存在';
        }

        return true;
    }

    /**
     * 禁用校验
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkAbleStatus(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        $admin = Admin::findOrEmpty($data['id']);
        if ($admin->isEmpty()) {
            return '管理员不存在';
        }

        if (0 == $value && is_super_admin((int) $data['id'])) {
            return '超级管理员不允许被禁用';
        }

        return true;
    }

    /**
     * 手机号校验
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkMobile(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        if ('' === (string) $value) {
            return true;
        }
        if (1 !== preg_match('/^1[3-9]\d{9}$/', (string) $value)) {
            return '手机号格式错误';
        }
        $exists = Admin::where('mobile', $value)->where('id', '<>', $data['id'] ?? $data['admin_id'] ?? 0)->find();
        if (!empty($exists)) {
            return '手机号已存在';
        }

        return true;
    }

    /**
     * 邮箱校验
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkEmail(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        if ('' === (string) $value) {
            return true;
        }
        if (false === filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return '邮箱格式错误';
        }
        $exists = Admin::where('email', $value)->where('id', '<>', $data['id'] ?? $data['admin_id'] ?? 0)->find();
        if (!empty($exists)) {
            return '邮箱已存在';
        }

        return true;
    }

    /**
     * 校验角色
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkRole(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        $admin = Admin::findOrEmpty($data['id']);
        if ($admin->isEmpty()) {
            return '管理员不存在';
        }

        if (is_super_admin((int) $data['id'])) {
            return true;
        }

        if (empty($data['role_id'])) {
            return '请选择角色';
        }

        return true;
    }

    /**
     * 列表角色筛选
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkListRoleId(mixed $value = null): bool|string
    {
        if ('' === $value || null === $value) {
            return true;
        }
        if (!is_numeric($value) || (int) $value <= 0) {
            return '角色参数值错误';
        }

        return true;
    }

    /**
     * 校验终端类型是否为合法的 TerminalEnum 值
     *
     * 登录接口只接收 TerminalEnum 的英文终端值，非法值直接拒绝。
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkTerminal(mixed $value = null): bool|string
    {
        if (null === TerminalEnum::fromValue($value)) {
            return '终端类型错误';
        }

        return true;
    }
}
