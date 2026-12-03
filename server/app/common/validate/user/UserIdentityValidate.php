<?php

declare(strict_types=1);

namespace app\common\validate\user;

use app\common\enum\user\UserIdentityStatusEnum;
use app\common\enum\user\UserNationEnum;
use app\common\enum\user\UserSexEnum;
use app\common\model\user\UserIdentity;

/**
 * 用户实名认证验证器（对应 user_identity 表）
 *
 * 后台只有查询、审核与删除，没有新增/编辑——提交动作归用户端，管理员改的是判词不是证件。
 * 归属字段 user_id 不在任何场景里：它只从登录态取，请求传了也不算数。
 */
class UserIdentityValidate extends \app\BaseValidate
{
    /**
     * 列表可排序列（图片与拼接展示的地区列不参与排序）
     */
    private const SORT_COLUMNS = [
        'id', 'user_id', 'name', 'id_card', 'sex', 'birthday', 'nation',
        'province', 'city', 'district', 'status', 'create_time', 'update_time',
    ];

    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'              => 'require|checkUserIdentity',
        // 「用户」框一个顶原先两个（用户ID + 用户名），关键词由 logic 侧同时命中 id/用户名/手机号/昵称
        'user_name'       => 'max:100',
        'name'            => 'require|length:1,32',
        // 证件号在列表是前缀模糊搜（审核员常只敲前 6 位区划码），完整格式校验只在提交与审核场景保留
        'id_card'         => 'require|checkIdCard',
        'sex'             => 'in:' . UserSexEnum::OTHER->value . ',' . UserSexEnum::MEN->value . ',' . UserSexEnum::WOMAN->value,
        'birthday'        => 'date',
        'nation'          => 'max:16',
        'address'         => 'max:255',
        'province'        => 'max:32',
        'city'            => 'max:32',
        'district'        => 'max:32',
        'issue_authority' => 'max:64',
        'valid_period'    => 'max:32|checkValidPeriod',
        'front_image'     => 'require|max:255',
        'back_image'      => 'require|max:255',
        'face_image'      => 'require|max:255',
        'status'          => 'require|in:' . UserIdentityStatusEnum::PENDING->value . ',' . UserIdentityStatusEnum::VERIFIED->value . ',' . UserIdentityStatusEnum::REJECTED->value,
        'reject_reason'   => 'max:255',
        // sort_field 的取值要在运行时拼（属性默认值只能是常量表达式），见 __construct
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'           => '参数缺失',
        'id.integer'           => '实名参数不正确',
        'name.require'         => '请填写真实姓名',
        'name.length'          => '真实姓名长度须在1-32位字符',
        'id_card.require'      => '请填写身份证号',
        'sex.in'               => '性别值不正确',
        'birthday.date'        => '生日格式不正确',
        'nation.max'           => '民族长度不能超过16',
        'nation.in'            => '民族不正确',
        'address.max'          => '证件住址长度不能超过255',
        'province.max'         => '省份长度不能超过32',
        'city.max'             => '城市长度不能超过32',
        'district.max'         => '区县长度不能超过32',
        'issue_authority.max'  => '签发机关长度不能超过64',
        'valid_period.max'     => '有效期限长度不能超过32',
        'front_image.require'  => '请上传身份证正面',
        'back_image.require'   => '请上传身份证反面',
        'face_image.require'   => '请上传人脸识别照',
        'front_image.max'      => '身份证正面地址长度不能超过255',
        'back_image.max'       => '身份证反面地址长度不能超过255',
        'face_image.max'       => '人脸识别照地址长度不能超过255',
        'status.require'       => '请选择审核状态',
        'status.in'            => '审核状态不正确',
        'reject_reason.max'    => '驳回原因长度不能超过255',
        'sort_field.in'        => '排序字段不正确',
    ];

    /**
     * 构造函数：拼出依赖列白名单与民族枚举的规则
     */
    public function __construct()
    {
        parent::__construct();

        $this->rule['sort_field'] = 'in:' . implode(',', self::SORT_COLUMNS);
        // 民族取值就是证件上的中文族名，只能从 56 项里选；空值由 think-validate 跳过 in
        $this->rule['nation']     = 'in:' . implode(',', UserNationEnum::values());
    }

    /**
     * 列表场景（后台）
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only([
            'id', 'user_name', 'name', 'id_card', 'sex', 'nation', 'address', 'status',
            'birthday_start', 'birthday_end', 'create_time_start', 'create_time_end',
            'update_time_start', 'update_time_end', 'page_no', 'page_size', 'sort_field', 'sort_order',
        ])
            ->remove('id', 'require|checkUserIdentity')
            ->remove('name', 'require')
            ->remove('id_card', 'require|checkIdCard')
            ->remove('status', 'require')
        ;
    }

    /**
     * 详情场景（后台）
     *
     * @return self
     */
    public function sceneDetail(): self
    {
        return $this->only(['id'])->append('id', 'integer');
    }

    /**
     * 审核场景（状态 + 弹窗里那几个输入框，一次请求写完）
     *
     * 除 id 与 status 外全是选填：页面上没改过的栏位不提交，未提交的键不进 only() 也就不校验。
     * status 只认「通过 / 驳回」两个终态——退回待审核由用户重新提交完成，不是审核动作。
     *
     * @return self
     */
    public function sceneAudit(): self
    {
        return $this->only([
            'id', 'status', 'reject_reason', 'nation', 'address',
            'issue_authority', 'valid_period', 'province', 'city', 'district', 'sex', 'birthday',
        ])
            ->append('id', 'integer')
            ->replace('status', 'require|in:' . UserIdentityStatusEnum::VERIFIED->value . ',' . UserIdentityStatusEnum::REJECTED->value)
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
     * 我的实名认证（用户端查询，无需参数；user_id 由控制器从登录态取）
     *
     * @return self
     */
    public function sceneSelfInfo(): self
    {
        return $this->only([]);
    }

    /**
     * 提交/更新实名认证（用户端）
     *
     * 性别、生日、民族、省市区都不在这里：前三者由证件号现算，后两者只有卡面与审核员能补。
     * 三张图（正面/反面/人脸）必填——没有图，后台审核就只是在看一段谁都能编的文字。
     *
     * @return self
     */
    public function sceneSelfSet(): self
    {
        return $this->only(['name', 'id_card', 'front_image', 'back_image', 'face_image']);
    }

    /**
     * 校验实名记录是否存在
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkUserIdentity(mixed $value = null): bool|string
    {
        $ids = is_array($value) ? $value : [$value];

        foreach ($ids as $id) {
            if (UserIdentity::findOrEmpty((int) $id)->isEmpty()) {
                return '实名记录不存在';
            }
        }

        return true;
    }

    /**
     * 证件号格式：15 位纯数字，或 18 位（前 17 位数字 + 末位校验码）
     *
     * 末位按 GB 11643 可能是字母 X，所以必须允许 X（大小写都收，落库前统一成大写），不能写成纯数字校验。
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkIdCard(mixed $value = null): bool|string
    {
        if (!preg_match('/^\d{15}$|^\d{17}[\dXx]$/', (string) $value)) {
            return '身份证号格式不正确';
        }

        return true;
    }

    /**
     * 有效期限照卡面原样存
     *
     * `2011.05.01-2031.05.01`、`2011.05.01-长期`，或整串就一个「长期」；空值由 think-validate 跳过。
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkValidPeriod(mixed $value = null): bool|string
    {
        $value = trim((string) $value);
        if ('长期' === $value) {
            return true;
        }

        if (!preg_match('/^(\d{4})\.(\d{2})\.(\d{2})-((\d{4})\.(\d{2})\.(\d{2})|长期)$/', $value, $m)) {
            return '有效期限格式不正确，如 2011.05.01-2031.05.01 或 2011.05.01-长期';
        }

        if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return '有效期限的起始日期无效';
        }

        // 结束是「长期」时 $m[5] 不参与匹配；是日期时得能构成合法日期，且不能早于起始
        if (isset($m[5]) && '' !== $m[5]) {
            if (!checkdate((int) $m[6], (int) $m[7], (int) $m[5])) {
                return '有效期限的结束日期无效';
            }
            if (sprintf('%04d%02d%02d', $m[1], $m[2], $m[3]) > sprintf('%04d%02d%02d', $m[5], $m[6], $m[7])) {
                return '有效期限的结束日期不能早于起始日期';
            }
        }

        return true;
    }
}
