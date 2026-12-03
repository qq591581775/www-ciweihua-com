<?php

declare(strict_types=1);

namespace app\common\validate\user;

use app\common\cache\user\UserAccountSafeCache;
use app\common\enum\StatusEnum;
use app\common\enum\user\UserLoginSceneEnum;
use app\common\enum\TerminalEnum;
use app\common\model\user\User;
use app\common\model\user\UserGroup;

/**
 * 用户验证
 */
class UserValidate extends \app\BaseValidate
{
    // 可排序列
    private const SORT_COLUMNS = [
        'id', 'sn', 'username', 'nickname', 'avatar', 'mobile', 'email', 'terminal',
        'status', 'create_time', 'update_time',
    ];

    // 可单字段更新列：后台只维护状态、分组，账号内容一律由用户端自己改
    private const EDIT_COLUMNS = ['status', 'group_id'];

    protected $regex = [
        'register' => '^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]+$',
        'password' => '/^(?![0-9]+$)(?![a-z]+$)(?![A-Z]+$)(?!([^(0-9a-zA-Z)]|[\(\)])+$)([^(0-9a-zA-Z)]|[\(\)]|[a-z]|[A-Z]|[0-9]){6,20}$/',
    ];

    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'                  => 'require|checkUser',
        'user_id'             => 'require',
        'nickname'            => 'length:1,32|checkNickname',
        'avatar'              => 'max:255',
        'password'            => 'require|length:6,32',
        'password_confirm'    => 'confirm',
        'mobile'              => 'mobile|checkMobile',
        'email'               => 'checkEmail',
        'field'               => 'require',
        'value'               => 'require',
        'status'              => 'require|in:0,1',
        'account'             => 'require|length:3,64',
        'agreement_consent'   => 'in:0,1',
        'code'                => 'require',
        'remark'              => 'max:128',
        'terminal'            => 'require|checkTerminal',
        'scene'               => 'require|in:' . UserLoginSceneEnum::ACCOUNT_PASSWORD->value . ',' . UserLoginSceneEnum::MOBILE_CAPTCHA->value . '|checkConfig',
        'update_value'        => 'require',
        // sort_field / update_field 两条要在构造时拼取值（属性默认值是常量表达式，
        // 不能调 implode 之类的函数），见下方 __construct
    ];

    /**
     * 构造函数：拼出依赖枚举取值的规则
     */
    public function __construct()
    {
        parent::__construct();

        $this->rule['sort_field']   = 'in:' . implode(',', self::SORT_COLUMNS);
        $this->rule['update_field'] = 'require|in:' . implode(',', self::EDIT_COLUMNS);
        $this->rule['terminal']     = 'require|checkTerminal|in:' . implode(',', TerminalEnum::userValues());
    }

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'                  => '请选择用户',
        'password.require'            => '请输入密码',
        'password.length'             => '密码长度为6-32个字符',
        'mobile.mobile'               => '手机号码格式错误',
        'nickname.length'             => '昵称长度为1-32个字符',
        'field.require'               => '请选择操作',
        'value.require'               => '请输入内容',
        'status.require'              => '请选择状态',
        'status.in'                   => '状态值不正确',
        'account.require'             => '请输入账号',
        'account.length'              => '账号长度必须在3-64位之间',
        'terminal.require'            => '终端参数缺失',
        'terminal.checkTerminal'      => '终端参数值不正确',
        'scene.require'               => '场景不能为空',
        'scene.in'                    => '场景值错误',
        'sort_field.in'               => '排序字段不正确',
        'type.require'                => '请选择明细类型',
        'type.in'                     => '明细类型不正确',
        'update_field.require'        => '字段不能为空',
        'update_field.in'             => '非法字段',
        'update_value.require'        => '字段不能为空',
        'code.require'                => '请填写验证码',
        'password_confirm.require'    => '请确认密码',
        'password_confirm.confirm'    => '两次输入的密码不一致',
        'account.regex'               => '账号须为字母数字组合',
        'password.regex'              => '密码须为6-20位字母、数字或符号组合，不能为纯数字/纯字母/纯符号',
    ];

    /**
     * 列表场景
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only([
            'terminal', 'group_id', 'status', 'page_no', 'page_size',
            'sort_field', 'sort_order',
        ])
            ->remove('status', 'require')
            ->remove('terminal', 'require|checkTerminal|in')
            ->append('group_id', 'integer|egt:0')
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
     * 单字段更新场景：后台只允许改状态、分组
     *
     * update_value 不在基础规则里强制 require，
     * 取值由 checkUpdateValue 自己兜住。
     *
     * @return self
     */
    public function sceneUpdate(): self
    {
        return $this->only(['id', 'update_field', 'update_value'])
            ->remove('update_value', 'require')
            ->append('update_value', 'checkUpdateValue')
        ;
    }

    /**
     * 终端校验：只接受 TerminalEnum 的英文终端值
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkTerminal(mixed $value = null): bool|string
    {
        return null === TerminalEnum::fromValue($value) ? '终端参数值不正确' : true;
    }

    /**
     * 按 update_field 校验单字段更新的值
     *
     * 字段本身由 update_field 的 in: 白名单挡住，这里只管取值。
     * 状态沿用原来的 0/1；分组必须存在且启用中——下拉里只出启用项，
     * 把用户塞进停用分组后台看不到第二眼，等于悄悄失联。
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkUpdateValue(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        $value = is_array($value) ? ($value[0] ?? '') : $value;

        return match ($field) {
            'status' => in_array((int) $value, [StatusEnum::ENABLED->value, StatusEnum::DISABLED->value], true)
                ? true
                : '状态值不正确',
            'group_id' => $this->checkGroupId($value),
            default => '非法字段',
        };
    }

    /**
     * 校验目标分组存在且启用中；0 表示移出分组
     *
     * @param mixed $value
     * @return bool|string
     */
    private function checkGroupId(mixed $value): bool|string
    {
        $groupId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if (false === $groupId) {
            return '请选择分组';
        }

        if (0 === $groupId) {
            return true;
        }

        if (UserGroup::where('id', $groupId)->where('status', StatusEnum::ENABLED->value)->findOrEmpty()->isEmpty()) {
            return '分组不存在或已停用';
        }

        return true;
    }

    /**
     * 账号密码登录场景
     *
     * @return self
     */
    public function sceneAccount(): self
    {
        return $this->only(['account', 'password', 'terminal', 'scene'])
            ->append('account', 'require')
            ->append('scene', 'require|checkConfig')
        ;
    }

    /**
     * 注册
     *
     * @return self
     */
    public function sceneRegister(): self
    {
        return $this->only(['terminal', 'account', 'password', 'password_confirm', 'agreement_consent'])
            ->append('account', 'require|length:3,12|checkAccount|regex:register')
            ->append('password', 'require|length:6,20|regex:password')
            ->append('password_confirm', 'require|confirm')
            ->append('agreement_consent', 'in:0,1')
        ;
    }

    /**
     * 重置登录密码
     *
     * @return self
     */
    public function sceneResetPassword(): self
    {
        // checkMobile 是「手机号不能已存在」（注册/换绑用），找回密码恰恰要求账号存在，必须去掉；
        // terminal 允许不传（老客户端兼容），传了就必须是 TerminalEnum 的合法值，用于记日志与设备追溯
        return $this->only(['terminal', 'mobile', 'code', 'password', 'password_confirm'])
            ->remove('terminal', 'require')
            ->append('mobile', 'require|mobile')
            ->remove('mobile', 'checkMobile')
            ->append('password', 'require|length:6,20|regex:password')
            ->append('password_confirm', 'require|confirm')
        ;
    }

    /**
     * 修改密码
     *
     * @return self
     */
    public function sceneChangePassword(): self
    {
        return $this->only(['password', 'password_confirm'])
            ->append('password', 'require|length:6,20|regex:password')
            ->append('password_confirm', 'require|confirm')
        ;
    }

    /**
     * 用户端更新资料
     *
     * @return self
     */
    public function sceneSetSelf(): self
    {
        return $this->only(['field', 'value'])->append('field', 'checkApiField');
    }

    /**
     * 更新头像昵称
     *
     * @return self
     */
    public function sceneUpdateUser(): self
    {
        return $this->only(['nickname', 'avatar'])->append('nickname', 'require')->append('avatar', 'require');
    }

    /**
     * 绑定手机号
     *
     * @return self
     */
    public function sceneBindMobile(): self
    {
        return $this->only(['mobile', 'code'])->append('mobile', 'require|mobile');
    }

    /**
     * 绑定邮箱
     *
     * @return self
     */
    public function sceneBindEmail(): self
    {
        return $this->only(['email', 'code'])->append('email', 'require|email');
    }

    /**
     * 用户信息校验
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkUser(mixed $value = null): bool|string
    {
        $userIds = is_array($value) ? $value : [$value];

        foreach ($userIds as $item) {
            if (!User::find($item)) {
                return '用户不存在！';
            }
        }

        return true;
    }

    /**
     * 校验注册账号（注册时字段名是 account，落到 user.username）
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkAccount(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        return $this->occupied('username', $value) ? '用户名已被使用' : true;
    }

    /**
     * 校验手机号唯一
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkMobile(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        return $this->occupied('mobile', $value, $data['id'] ?? null) ? '该手机号已被使用' : true;
    }

    /**
     * 校验邮箱
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkEmail(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        // 空值表示「不填 / 清空」，写入时会被归成 NULL，不参与格式与占用判定
        if ('' === $value || null === $value) {
            return true;
        }
        if (false === filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return '邮箱格式错误';
        }

        return $this->occupied('email', $value, $data['id'] ?? null) ? '该邮箱已被使用' : true;
    }

    /**
     * 校验昵称唯一
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkNickname(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        return $this->occupied('nickname', $value, $data['id'] ?? null) ? '昵称已被使用' : true;
    }

    /**
     * 判断某个身份字段的值是否已被别的账号占用
     *
     * username / nickname / mobile / email / sn 在库上都是唯一索引，后台不再提供删除，
     * 删除即物理删除，占用判定只查在册行：
     * 只查在册账号会让校验放行、写入时退化成数据库 1062，
     * 用户看到的是原始 SQL 而不是「已被使用」。
     *
     * @param string $field    字段名
     * @param mixed  $value    待校验的值，空值表示未填写 / 清空，不参与占用判定
     * @param mixed  $exceptId 排除的账号 id，支持数组（批量改字段时整批都不算占用）
     * @return bool
     */
    private function occupied(string $field, mixed $value, mixed $exceptId = null): bool
    {
        if (null === $value || '' === $value) {
            return false;
        }

        $query = User::where($field, $value);

        $exceptId = array_values(array_filter((array) $exceptId, fn ($id) => null !== $id && '' !== $id && 0 !== $id));
        if (!empty($exceptId)) {
            $query->whereNotIn('id', $exceptId);
        }

        return !$query->findOrEmpty()->isEmpty();
    }

    /**
     * 登录场景相关校验
     *
     * @param mixed $scene
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkConfig(mixed $scene = null, mixed $rule = null, array $data = []): bool|string
    {
        $config = config('login.login_way', []);
        if (!in_array($scene, $config)) {
            return '不支持的登录方式';
        }

        // 账号密码登录
        if (UserLoginSceneEnum::ACCOUNT_PASSWORD->value == $scene) {
            if (!isset($data['password'])) {
                return '请输入密码';
            }

            return $this->checkPassword($data['password'], [], $data);
        }

        // 手机验证码登录
        if (UserLoginSceneEnum::MOBILE_CAPTCHA->value == $scene) {
            if (!isset($data['code'])) {
                return '请输入手机验证码';
            }

            return $this->checkCode($data['code'], [], $data);
        }

        return true;
    }

    /**
     * 登录密码校验
     *
     * @param mixed $password
     * @param mixed $other
     * @param array $data
     * @return bool|string
     */
    public function checkPassword(mixed $password = null, mixed $other = null, array $data = []): bool|string
    {
        // 账号安全机制，连续输错后锁定，防止账号密码暴力破解
        $userAccountSafeCache = new UserAccountSafeCache();
        if (!$userAccountSafeCache->isSafe()) {
            return '密码连续' . $userAccountSafeCache->count . '次输入错误，请' . $userAccountSafeCache->minute . '分钟后重试';
        }

        $where = UserLoginSceneEnum::ACCOUNT_PASSWORD->value == $data['scene']
            // 用户名 / 手机号 / 邮箱 任一 + 密码：三个字段的值不会重叠（库里都是唯一索引）
            ? ['username|mobile|email' => $data['account']]
            // 验证码登录只认手机号，条件不能为空，否则命中任意账号
            : ['mobile' => $data['account']]
        ;

        $userInfo = User::where($where)
            ->field(['password,status'])
            ->findOrEmpty()
        ;

        if ($userInfo->isEmpty()) {
            return '用户不存在';
        }

        // 账号状态 0=禁用 1=正常
        if (0 == $userInfo['status']) {
            return '用户已禁用';
        }

        if (empty($userInfo['password'])) {
            $userAccountSafeCache->record();

            return '用户不存在';
        }

        $legacySalt = config('site.unique_identification', 'movesay');
        if (!verify_password((string) $password, (string) $userInfo['password'], (string) $legacySalt)) {
            $userAccountSafeCache->record();

            return '密码错误';
        }
        // 旧 md5 格式命中：平滑升级为 bcrypt，下次登录直接走 password_verify
        if (!str_starts_with((string) $userInfo['password'], '$2')) {
            $userInfo->password = create_password((string) $password);
            $userInfo->save();
        }

        $userAccountSafeCache->relieve();

        return true;
    }

    /**
     * 校验验证码（核心未内置短信通道，验证码登录不可用）
     *
     * @param mixed $code
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkCode(mixed $code = null, mixed $rule = null, array $data = []): bool|string
    {
        return '短信服务未配置';
    }

    /**
     * 用户端可改字段
     *
     * 手机号与邮箱不在这里：两个都要先过验证码，走 bindMobile / bindEmail
     *
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    public function checkApiField(mixed $value = null, mixed $rule = null, array $data = []): bool|string
    {
        $allowField = ['nickname', 'username', 'avatar'];
        if (!in_array($value, $allowField, true)) {
            return '参数错误';
        }
        if (in_array($value, ['username', 'nickname'], true)) {
            $label = 'username' === $value ? '用户名' : '昵称';
            if ($this->occupied($value, $data['value'] ?? null, $data['id'] ?? null)) {
                return $label . '已被使用';
            }
        }

        return true;
    }
}
