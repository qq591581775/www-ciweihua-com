<?php

declare(strict_types=1);

namespace app\common\validate\admin;

use app\BaseValidate;
use app\common\enum\admin\AdminTokenStatusEnum;
use app\common\enum\TerminalEnum;
use app\common\model\admin\AdminToken;

/**
 * 管理员令牌验证器（对应 admin_token 表，仅列表/详情/删除）
 */
class AdminTokenValidate extends BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'           => 'require|checkToken',
        // 「管理员」框关键词由 logic 侧同时命中 管理员ID/用户名
        'admin_name'   => 'max:100',
        'admin_id'     => 'integer',
        'token'        => 'max:255',
        // is_valid 为逻辑派生查询参数（依据 expire_time 计算），非表列
        'is_valid'     => 'in:' . AdminTokenStatusEnum::EXPIRED->value . ',' . AdminTokenStatusEnum::VALID->value,
        // 令牌不给排序：32 位随机串，排了没有阅读意义
        'sort_field'   => 'in:id,admin_id,terminal,update_time,expire_time',
    ];

    /**
     * 终端值来自 TerminalEnum，无法写进属性默认值，构造时拼入规则
     */
    public function __construct()
    {
        parent::__construct();
        $this->rule['terminal'] = 'in:' . implode(',', TerminalEnum::values());
    }

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'    => '参数缺失',
        'terminal.in'   => '终端类型值不正确',
        'is_valid.in'   => '令牌状态值不正确',
        'sort_field.in' => '排序字段不正确',
    ];

    /**
     * 列表场景
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only([
            'id', 'admin_id', 'admin_name', 'token', 'terminal', 'is_valid', 'keyword',
            'update_time_start', 'update_time_end',
            'expire_time_start', 'expire_time_end',
            'sort_field', 'sort_order', 'page_no', 'page_size',
        ])
            ->remove('id', 'require|checkToken')
            ->append('keyword', 'max:64')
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
     * 删除场景（id 可为单个或数组，批量强制下线）
     *
     * @return self
     */
    public function sceneDelete(): self
    {
        return $this->only(['id']);
    }

    /**
     * 校验令牌
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkToken(mixed $value = null): bool|string
    {
        $ids = is_array($value) ? $value : [$value];
        foreach ($ids as $id) {
            if (AdminToken::findOrEmpty($id)->isEmpty()) {
                return '令牌不存在';
            }
        }

        return true;
    }
}
