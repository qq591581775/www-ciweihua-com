<?php

declare(strict_types=1);

namespace app\common\validate\user;

use app\common\enum\user\UserAddressIsDefaultEnum;
use app\common\model\user\UserAddress;

/**
 * 用户收货地址验证器（对应 user_address 表）
 *
 * 后台只有查询与删除，因此不给 update_field 规则；写入场景（add/edit）服务用户端接口，
 * 归属字段 user_id 不在任何场景里——它只从登录态取，请求传了也不算数。
 */
class UserAddressValidate extends \app\BaseValidate
{
    /**
     * 列表可排序列（省市区与详情是拼接展示的文本列，不参与排序）
     */
    private const SORT_COLUMNS = ['id', 'user_id', 'consignee', 'mobile', 'is_default', 'create_time', 'update_time'];

    /**
     * 一个用户的地址条数上限
     *
     * 地址本不是无限增长的凭证，不设上限等于给用户一个可以无限写行的入口；
     * 20 条够任何个人用户用，超出即视为异常写入。
     */
    public const MAX_PER_USER = 20;

    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'        => 'require|checkUserAddress',
        // 「用户」框一个顶原先两个（用户ID + 用户名），关键词由 logic 侧同时命中 id/用户名/手机号/昵称
        'user_name' => 'max:100',
        'consignee' => 'require|length:1,30',
        'mobile'    => 'require|mobile',
        'province'  => 'require|max:50',
        'city'      => 'require|max:50',
        'district'  => 'require|max:50',
        'detail'    => 'require|length:1,255',
        'is_default' => 'in:' . UserAddressIsDefaultEnum::NO->value . ',' . UserAddressIsDefaultEnum::YES->value,
        // region 是「所在地区」筛选关键词（同时命中省/市/区），非表列
        'region'    => 'max:50',
        // sort_field 的取值要在运行时拼（属性默认值只能是常量表达式），见 __construct
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'        => '参数缺失',
        'id.integer'        => '地址参数不正确',
        'consignee.require' => '请填写收货人',
        'consignee.length'  => '收货人长度须在1-30位字符',
        'mobile.require'    => '请填写联系电话',
        'mobile.mobile'     => '联系电话格式不正确',
        'province.require'  => '请填写省份',
        'province.max'      => '省份长度不能超过50',
        'city.require'      => '请填写城市',
        'city.max'          => '城市长度不能超过50',
        'district.require'  => '请填写区县',
        'district.max'      => '区县长度不能超过50',
        'detail.require'    => '请填写详细地址',
        'detail.length'     => '详细地址长度须在1-255位字符',
        'is_default.in'     => '默认标记值不正确',
        'sort_field.in'     => '排序字段不正确',
    ];

    /**
     * 构造函数：拼出依赖列白名单的规则
     */
    public function __construct()
    {
        parent::__construct();

        $this->rule['sort_field'] = 'in:' . implode(',', self::SORT_COLUMNS);
    }

    /**
     * 列表场景（后台）
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only([
            'id', 'user_name', 'consignee', 'mobile', 'region', 'is_default',
            'create_time_start', 'create_time_end', 'page_no', 'page_size', 'sort_field', 'sort_order',
        ])
            ->remove('id', 'require|checkUserAddress')
            ->remove('consignee', 'require')
            ->remove('mobile', 'require|mobile')
            ->remove('province', 'require')
            ->remove('city', 'require')
            ->remove('district', 'require')
            ->remove('detail', 'require')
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
     * 新增场景（用户端）
     *
     * @return self
     */
    public function sceneAdd(): self
    {
        return $this->only(['consignee', 'mobile', 'province', 'city', 'district', 'detail', 'is_default']);
    }

    /**
     * 编辑场景（用户端）
     *
     * @return self
     */
    public function sceneEdit(): self
    {
        return $this->only(['id', 'consignee', 'mobile', 'province', 'city', 'district', 'detail', 'is_default'])
            ->append('id', 'integer')
        ;
    }

    /**
     * 删除场景（后台批量，id 支持数组）
     *
     * @return self
     */
    public function sceneDelete(): self
    {
        return $this->only(['id']);
    }

    /**
     * 用户端删除场景：只认单条标量 id
     *
     * 批量删是后台的干预动作，用户端接口传数组进来会被 (int) 悄悄折成第一条，
     * 与其依赖控制器的手动转换，不如在校验层就把形状定死。
     *
     * @return self
     */
    public function sceneRemove(): self
    {
        return $this->only(['id'])->append('id', 'integer');
    }

    /**
     * 设为默认场景（用户端，取值形状同 sceneRemove）
     *
     * @return self
     */
    public function sceneSetDefault(): self
    {
        return $this->sceneRemove();
    }

    /**
     * 校验地址是否存在
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkUserAddress(mixed $value = null): bool|string
    {
        $ids = is_array($value) ? $value : [$value];

        foreach ($ids as $id) {
            if (UserAddress::findOrEmpty((int) $id)->isEmpty()) {
                return '地址不存在';
            }
        }

        return true;
    }
}
