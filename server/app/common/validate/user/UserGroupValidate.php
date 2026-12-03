<?php

declare(strict_types=1);

namespace app\common\validate\user;

use app\common\enum\StatusEnum;
use app\common\model\user\UserGroup;

/**
 * 用户分组验证器（对应 user_group 表）
 */
class UserGroupValidate extends \app\BaseValidate
{
    /**
     * 列表可排序列
     */
    private const SORT_COLUMNS = ['id', 'name', 'sort', 'status', 'remark', 'create_time', 'update_time'];

    /**
     * 单字段可更新列
     */
    private const EDIT_COLUMNS = ['name', 'sort', 'status', 'remark'];

    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'           => 'require|checkUserGroup',
        'name'         => 'require|length:1,50|checkName',
        'sort'         => 'integer|egt:0',
        'status'       => 'require|in:0,1',
        'remark'       => 'max:255',
        'update_value' => 'require',
        // sort_field / update_field 的取值要在运行时拼（属性默认值只能是常量表达式），见 __construct
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'                  => '参数缺失',
        'name.require'                => '请填写分组名称',
        'name.length'                 => '分组名称长度须在1-50位字符',
        'sort.integer'                => '排序值不正确',
        'sort.egt'                    => '排序值不正确',
        'status.require'              => '请选择分组状态',
        'status.in'                   => '分组状态值错误',
        'remark.max'                  => '备注长度不能超过255',
        'sort_field.in'               => '排序字段不正确',
        'update_field.require'        => '字段不能为空',
        'update_field.in'             => '非法字段',
        'update_value.require'        => '字段不能为空',
    ];

    /**
     * 构造函数：拼出依赖列白名单的规则
     */
    public function __construct()
    {
        parent::__construct();

        $this->rule['sort_field']   = 'in:' . implode(',', self::SORT_COLUMNS);
        $this->rule['update_field'] = 'require|in:' . implode(',', self::EDIT_COLUMNS);
    }

    /**
     * 列表场景
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only(['id', 'name', 'remark', 'status', 'sort_min', 'sort_max', 'create_time_start', 'create_time_end', 'page_no', 'page_size', 'sort_field', 'sort_order'])
            ->remove('name', 'require|checkName')
            ->remove('id', 'require|checkUserGroup')
            ->remove('status', 'require')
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
     * 新增场景
     *
     * @return self
     */
    public function sceneAdd(): self
    {
        return $this->only(['name', 'sort', 'status', 'remark']);
    }

    /**
     * 编辑场景
     *
     * @return self
     */
    public function sceneEdit(): self
    {
        return $this->only(['id', 'name', 'sort', 'status', 'remark']);
    }

    /**
     * 删除场景
     *
     * @return self
     */
    public function sceneDelete(): self
    {
        return $this->only(['id']);
    }

    /**
     * 单字段更新场景
     *
     * @return self
     */
    public function sceneUpdate(): self
    {
        return $this->only(['id', 'update_field', 'update_value'])
            ->append('update_value', 'checkUpdateValue')
        ;
    }

    /**
     * 校验分组是否存在
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkUserGroup(mixed $value = null): bool|string
    {
        $ids = is_array($value) ? $value : [$value];

        foreach ($ids as $id) {
            if (UserGroup::findOrEmpty((int) $id)->isEmpty()) {
                return '分组不存在';
            }
        }

        return true;
    }

    /**
     * 校验分组名称唯一（新增/编辑弹窗用）
     *
     * 不用框架的 unique 规则，改为显式查询后给出中文提示。
     * 删除即物理删除，uk_name 只被在册行占用。
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkName(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        return $this->nameOccupied((string) $value, (array) ($data['id'] ?? [])) ? '分组名称已存在' : true;
    }

    /**
     * 按 update_field 套对应列的取值规则
     *
     * 不用场景里给 $this->rule 赋值：框架 check() 先取规则快照再执行场景方法，
     * 赋值不生效；append 的规则才是在逐字段校验时合并进去的（见 think-validate 的 checkItems）。
     * 一条自定义规则同时拿到 update_field 与 update_value，才能按列判取值。
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkUpdateValue(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        $field = (string) ($data['update_field'] ?? '');
        $value = is_array($value) ? ($value[0] ?? '') : $value;

        return match ($field) {
            'name' => $this->checkNameValue($value, $data),
            'sort' => (false !== filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]))
                ? true
                : '排序值不正确',
            'status' => in_array((int) $value, [StatusEnum::ENABLED->value, StatusEnum::DISABLED->value], true)
                ? true
                : '分组状态值错误',
            'remark' => mb_strlen((string) $value) <= 255 ? true : '备注长度不能超过255',
            default => '非法字段',
        };
    }

    /**
     * 行内改名称：长度与查重都要跟弹窗编辑一个口径
     *
     * @param mixed $value
     * @param array $data
     * @return bool|string
     */
    private function checkNameValue(mixed $value, array $data): bool|string
    {
        $name = trim((string) $value);
        $len  = mb_strlen($name);
        if ($len < 1 || $len > 50) {
            return '分组名称长度须在1-50位字符';
        }

        // 批量改同一个名称时整批都不算占用，否则第二个人必然撞第一个人的新名字
        if ($this->nameOccupied($name, (array) ($data['id'] ?? []))) {
            return '分组名称已存在';
        }

        return true;
    }

    /**
     * 判断名称是否已被占用
     *
     * @param string $name      分组名称
     * @param array  $exceptIds 排除的分组 id，支持数组
     * @return bool
     */
    private function nameOccupied(string $name, array $exceptIds): bool
    {
        if ('' === trim($name)) {
            return false;
        }

        $query = UserGroup::where('name', trim($name));

        $exceptIds = array_values(array_filter($exceptIds, fn ($id) => null !== $id && '' !== $id && 0 !== $id));
        if (!empty($exceptIds)) {
            $query->whereNotIn('id', $exceptIds);
        }

        return !$query->findOrEmpty()->isEmpty();
    }
}
