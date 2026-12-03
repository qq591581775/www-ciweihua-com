<?php

declare(strict_types=1);

namespace app\common\logic\user;

use app\common\enum\StatusEnum;
use app\common\enum\sys\MailSceneEnum;
use app\common\enum\sys\SmsSceneEnum;
use app\common\enum\user\UserLoginSceneEnum;
use app\common\enum\user\UserLogTypeEnum;
use app\common\enum\TerminalEnum;
use app\common\logic\cms\CmsAgreementConsentLogic;
use app\common\enum\YesNoEnum;
use app\common\exception\BusinessException;
use app\common\logic\sys\SysFileLogic;
use app\common\model\user\User;
use app\common\model\user\UserGroupMap;
use app\common\service\mail\MailService;
use app\common\service\sms\SmsService;
use app\common\service\token\UserTokenService;
use app\common\service\user\event\UserLoginEvent;
use app\common\service\user\event\UserLogoutEvent;
use app\common\service\user\event\UserRegisterEvent;
use think\facade\Db;

/**
 * 用户账号逻辑（C 端：注册/登录/个人信息/微信授权/密码/手机号/邮箱）
 */
class UserAccountLogic extends \app\BaseLogic
{
    /**
     * 账号密码注册（只创建账号并记注册日志，登录态由登录接口签发）
     *
     * @param array $params
     */
    public function register(array $params)
    {
        // 协议开关开启时，注册必须带上「已阅读并同意」，不能只靠前端勾选
        if (1 === (int) config('login.login_agreement', 0) && 1 !== (int) ($params['agreement_consent'] ?? 0)) {
            throw new BusinessException('请先阅读并同意用户协议与隐私协议');
        }

        Db::startTrans();

        try {
            $terminal       = TerminalEnum::fromValue($params['terminal'] ?? null) ?? TerminalEnum::WEB;
            $user           = new User();
            $user->sn       = $user->buildSn();
            $user->username = $params['account'] ?? $user->buildUsername();
            $user->nickname = $user->buildNickname();
            $password       = create_password($params['password']);
            $avatar         = config('default_image.user_avatar');

            $payload = [
                'sn' => $user->sn,
                'username' => $user->username,
                'nickname' => $user->nickname,
                'avatar' => $avatar,
                'password' => $password,
                'terminal' => $terminal->value,
            ];

            $user = User::create($payload);

            // 协议开关开启时，注册成功即按当前所有启用协议落同意记录，事后可追溯到具体版本
            if (1 === (int) config('login.login_agreement', 0)) {
                CmsAgreementConsentLogic::recordRegister(
                    (int) $user->id,
                    'wap' === $terminal->dir() ? 'wap' : 'web'
                );
            }

            event('UserRegister', new UserRegisterEvent($user->id, $terminal->value, []));

            Db::commit();

            // 注册只记一条注册日志：注册页注册成功后引导用户去登录，
            // 这里不能提前签发 token / 记登录，否则会留下实际没人使用的「幽灵登录设备」。
            UserLogLogic::record(UserLogTypeEnum::REGISTER->value, (int) $user->id, $terminal->value, (string) $user->nickname, (string) $user->sn, (string) $user->username);

            $avatarUrl = SysFileLogic::getFileUrl($user->avatar ?: config('default_image.user_avatar'));

            return [
                'nickname' => $user->nickname,
                'sn'       => $user->sn,
                'avatar'   => $avatarUrl,
            ];
        } catch (\Exception $e) {
            Db::rollback();

            // 原样抛出：非业务异常交给 ExceptionHandle 记日志并统一口径，
            // 不把 SQL 原文（带表名、索引名）当提示语吐给用户
            throw $e;
        }
    }

    /**
     * 用户名/手机号/邮箱 密码登录、手机号验证码登录
     *
     * @param array $params
     */
    public function login(array $params)
    {
        try {
            // 三个身份字段在库里都是唯一索引，同一个输入不会命中两行
            $where = ['username|mobile|email' => $params['account']];
            if (UserLoginSceneEnum::MOBILE_CAPTCHA->value == $params['scene']) {
                $where = ['mobile' => $params['account']];
            }

            $user = User::where($where)->findOrEmpty();
            if ($user->isEmpty()) {
                throw new BusinessException('用户不存在');
            }

            // 账号密码场景必须校验密码：这里以前直接按账号发令牌，等于没有密码
            if (
                UserLoginSceneEnum::ACCOUNT_PASSWORD->value == (int) $params['scene']
                && !verify_password((string) ($params['password'] ?? ''), (string) $user->password)
            ) {
                throw new BusinessException('账号或密码错误');
            }

            if (StatusEnum::DISABLED->value === (int) $user->status) {
                throw new BusinessException('账号已停用');
            }

            $terminal = TerminalEnum::fromValue($params['terminal'] ?? null) ?? TerminalEnum::WEB;
            $userInfo = UserTokenService::setToken($user->id, $terminal->value);

            event('UserLogin', new UserLoginEvent($user->id, $terminal->value, [
                'ip' => request()->ip(),
            ]));

            UserLogLogic::record(UserLogTypeEnum::LOGIN->value, (int) $user->id, $terminal->value, (string) $user->nickname, (string) $user->sn);

            $avatar = $user->avatar ?: config('default_image.user_avatar');
            $avatar = SysFileLogic::getFileUrl($avatar);

            return [
                'nickname' => $userInfo['nickname'],
                'sn' => $userInfo['sn'],
                'mobile' => $userInfo['mobile'],
                'avatar' => $avatar,
                'token' => $userInfo['token'],
            ];
        } catch (\Exception $e) {
            throw $e instanceof BusinessException ? $e : new BusinessException($e->getMessage());
        }
    }

    /**
     * 退出登录
     *
     * @param array $userInfo
     */
    public function logout(array $userInfo)
    {
        if (!isset($userInfo['token'])) {
            return false;
        }

        $result = UserTokenService::expireToken($userInfo['token']);

        if (false !== $result) {
            event('UserLogout', new UserLogoutEvent($userInfo['user_id'] ?? 0, $userInfo['terminal'] ?? '', []));
            // 退出时上下文里没有昵称/SN，交给 record 回查补齐
            UserLogLogic::record(UserLogTypeEnum::LOGOUT->value, (int) ($userInfo['user_id'] ?? 0), $userInfo['terminal'] ?? 0);
        }

        return $result;
    }

    /**
     * 重置登录密码
     *
     * 找回密码成功后要让该账号此前的登录令牌全部失效，并记一条「找回密码」日志：
     * 旧密码能做的事，不能因为用户换了个密码就继续留在旧设备上。
     *
     * @param array $params
     *
     * @return bool
     */
    public function resetPassword(array $params): bool
    {
        try {
            // 找回密码要求该手机号已有账号，否则 0 行更新会误报「操作成功」
            $user = User::where('mobile', $params['mobile'])->findOrEmpty();
            if ($user->isEmpty()) {
                throw new BusinessException('该手机号尚未注册');
            }

            // 重置密码需先过短信验证码（场景：找回密码）
            $this->smsVerify((string) $params['mobile'], SmsSceneEnum::FIND_PASSWORD, (string) ($params['code'] ?? ''));

            $password = create_password($params['password']);
            $terminal = TerminalEnum::fromValue($params['terminal'] ?? null) ?? TerminalEnum::WEB;

            $user->save(['password' => $password]);

            // 密码已变，旧设备上的令牌立即作废；保留记录，后台登录设备页显示「已过期」
            UserTokenService::expireAllTokens((int) $user->id);
            UserLogLogic::record(
                UserLogTypeEnum::RESET_PASSWORD->value,
                (int) $user->id,
                $terminal->value,
                (string) $user->nickname,
                (string) $user->sn,
                (string) $user->username
            );

            return true;
        } catch (\Exception $e) {
            throw new BusinessException($e->getMessage());
        }
    }

    /**
     * 更新用户信息
     *
     * @param array $params
     * @param int   $userId
     *
     * @return bool
     */
    public function updateUser(array $params, int $userId): bool
    {
        $avatar = SysFileLogic::setFileUrl($params['avatar']);
        User::where(['id' => $userId])->update([
            'nickname' => $params['nickname'],
            'avatar' => $avatar,
        ]);

        return true;
    }

    /**
     * 个人中心
     *
     * @param array $userInfo
     *
     * @return array
     */
    public function center(array $userInfo): array
    {
        $user = User::where(['id' => $userInfo['user_id']])
            ->field('id,sn,username,nickname,avatar,mobile,email,create_time,password')
            ->findOrEmpty()
        ;

        $userId = (int) $userInfo['user_id'];

        $user['has_password'] = !empty($user['password']);
        $user->hidden(['password']);

        return $user->toArray();
    }

    /**
     * 个人信息
     *
     * 栏位严格等于 user 表的物理列（派生展示值 *_desc 与 avatar_desc 除外）；
     * has_password / version 不是 user 表字段，是「账户安全」「用户设置」页要的非字段值
     * group_name 同理：分组在关联表里，按当前用户反查后附带下发
     *
     * @param int $userId
     *
     * @return array
     */
    public function info(int $userId): array
    {
        $user = User::where('id', $userId)
            ->field('id,sn,username,nickname,avatar,mobile,email,terminal,status,create_time,update_time,password')
            ->append(['avatar_desc'])
            ->findOrEmpty()
        ;

        if ($user->isEmpty()) {
            return [];
        }

        $hasPassword = !empty($user['password']);
        $user->hidden(['password']);

        $data = $user->toArray();

        $data['terminal_desc'] = TerminalEnum::fromValue($data['terminal'] ?? null)?->label() ?? '';
        $data['status_desc']  = StatusEnum::tryFrom($data['status'] ?? null)?->desc() ?? '';
        $data['group_name']   = (string) Db::name('user_group_map')
            ->alias('m')
            ->join('user_group g', 'g.id = m.group_id')
            ->where('m.user_id', $userId)
            ->order('g.sort', 'desc')
            ->order('g.id', 'asc')
            ->value('g.name');
        $data['group_ids'] = UserGroupMap::where('user_id', $userId)->column('group_id');

        $data['has_password'] = $hasPassword;
        $data['version']      = config('site.version');

        return $data;
    }

    /**
     * 设置用户信息
     *
     * @param int   $userId
     * @param array $params
     */
    public function setInfo(int $userId, array $params): void
    {
        $params['id'] = $userId;
        $this->setUserInfo($params);
    }

    /**
     * 更新用户信息（单字段）
     *
     * @param array $params
     */
    public function setUserInfo(array $params)
    {
        if ('nickname' === $params['field']) {
            User::update(['id' => $params['id'], 'nickname' => $params['value']]);

            return;
        }
        if ('avatar' === $params['field']) {
            $avatar = SysFileLogic::setFileUrl($params['value']);
            User::update(['id' => $params['id'], 'avatar' => $avatar]);

            return;
        }

        // 实名相关字段（sex/real_name/birthday）不在这里：证件信息归 user_identity，
        // 由 /api/user.identity/set 提交，checkApiField 的白名单也从不放它们过来
        return User::update([
            'id' => $params['id'],
            $params['field'] => $params['value'],
        ]);
    }

    /**
     * 修改密码
     *
     * @param array $params
     * @param int   $userId
     *
     * @return bool
     */
    public function changePassword(array $params, int $userId): bool
    {
        try {
            $user = User::findOrEmpty($userId);
            if ($user->isEmpty()) {
                throw new \Exception('用户不存在');
            }

            if (!empty($user['password'])) {
                if (empty($params['old_password'])) {
                    throw new BusinessException('请填写旧密码');
                }
                $legacySalt = config('site.unique_identification', 'movesay');
                if (!verify_password($params['old_password'], (string) $user['password'], (string) $legacySalt)) {
                    throw new BusinessException('原密码不正确');
                }
            }

            $user->password = create_password($params['password']);
            $user->save();

            return true;
        } catch (\Exception $e) {
            throw new BusinessException($e->getMessage());
        }
    }

    /**
     * 绑定手机号
     *
     * @param array $params
     *
     * @return bool
     */
    public function bindMobile(array $params): bool
    {
        // 手机号是否已被别的账号占用由验证器 checkMobile 拦（已排除自己），
        // 这里只做验证码校验与写入；库里 mobile 是唯一索引，并发抢号落到索引上由 DuplicateException 兜底。
        $this->smsVerify(
            (string) $params['mobile'],
            'bind' == $params['type'] ? SmsSceneEnum::BIND_MOBILE : SmsSceneEnum::CHANGE_MOBILE,
            (string) ($params['code'] ?? '')
        );

        User::update([
            'id' => $params['user_id'],
            'mobile' => $params['mobile'],
        ]);

        return true;
    }

    /**
     * 绑定邮箱
     *
     * 与手机号同构：绑新邮箱 / 换邮箱是两个邮件场景，文案各自独立
     *
     * @param array $params
     *
     * @return bool
     */
    public function bindEmail(array $params): bool
    {
        // 同 bindMobile：占用判定在 checkEmail，这里只管验证码与写入
        $this->mailVerify(
            (string) $params['email'],
            'bind' == $params['type'] ? MailSceneEnum::BIND_EMAIL : MailSceneEnum::CHANGE_EMAIL,
            (string) ($params['code'] ?? '')
        );

        User::update([
            'id' => $params['user_id'],
            'email' => $params['email'],
        ]);

        return true;
    }

    /**
     * 微信登录通道（核心未内置）
     */
    /**
     * 校验短信验证码（通过即失效）
     *
     * @param string       $mobile 手机号
     * @param SmsSceneEnum $scene  业务场景，决定用哪个模板
     * @param string       $code   用户输入的验证码
     */
    private function smsVerify(string $mobile, SmsSceneEnum $scene, string $code): void
    {
        if ('' === trim($code)) {
            throw new BusinessException('请输入验证码');
        }

        SmsService::verifyCode($mobile, $scene->value, $code);
    }

    /**
     * 校验邮件验证码（通过即失效）
     *
     * @param string        $email 邮箱
     * @param MailSceneEnum $scene 业务场景，决定邮件文案与缓存键
     * @param string        $code  用户输入的验证码
     */
    private function mailVerify(string $email, MailSceneEnum $scene, string $code): void
    {
        if ('' === trim($code)) {
            throw new BusinessException('请输入验证码');
        }

        MailService::verifyCode($email, $scene->value, $code);
    }
}
