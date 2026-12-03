<?php

declare(strict_types=1);

namespace tests\unit\common\logic\user;

use app\common\enum\user\UserLogTypeEnum;
use app\common\enum\user\UserLoginSceneEnum;
use app\common\enum\TerminalEnum;
use app\common\exception\BusinessException;
use app\common\logic\user\UserAccountLogic;
use app\common\model\user\User;
use app\common\model\user\UserLog;
use app\common\model\user\UserToken;
use app\common\service\token\UserTokenService;
use tests\TestCase;
use think\facade\Cache;

/**
 * 用户账号逻辑测试
 *
 * 短信/邮件验证码通道与微信通道（核心未内置）不在此覆盖真实发送，只验证拒绝分支。
 */
class UserAccountLogicTest extends TestCase
{
    private function makeUser(array $extra = []): User
    {
        return User::create(array_merge([
            'sn'       => 'U' . mt_rand(10000000, 99999999),
            'username' => 'ua_' . substr(uniqid(), -6),
            // user.nickname 唯一索引：同一测试里建多个用户必须各用不同昵称
            'nickname' => '账号用户' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'terminal' => 'web',
            'status'   => 1,
        ], $extra));
    }

    public function testRegisterCreatesUserWithoutToken(): void
    {
        $account = 'reg_' . substr(uniqid(), -6);
        $result  = (new UserAccountLogic())->register([
            'account'  => $account,
            'password' => '123456',
            'terminal' => TerminalEnum::WEB->value,
            'agreement_consent' => 1,
        ]);

        // 注册页注册成功后引导去登录，后端不应提前签发登录令牌、也不应记登录日志
        $this->assertArrayNotHasKey('token', $result);

        $user = User::where('username', $account)->findOrEmpty();
        $this->assertFalse($user->isEmpty(), '注册应生成 user 记录');
        $this->assertSame(0, UserToken::where('user_id', $user->id)->count(), '注册不应生成登录设备');
        $this->assertSame(1, UserLog::where('user_id', $user->id)->where('type', UserLogTypeEnum::REGISTER->value)->count());
        $this->assertSame(0, UserLog::where('user_id', $user->id)->where('type', UserLogTypeEnum::LOGIN->value)->count());
        $this->assertSame($account, (string) UserLog::where('user_id', $user->id)->value('username'));

        // 注册勾选协议后，服务端要为每个启用中的协议落一条 register 同意记录；
        // 站点没有启用中的协议时（协议开关关闭、协议表为空），不产生同意记录，跳过该断言。
        $enabled = 1 === (int) config('login.login_agreement', 0)
            ? (int) \app\common\model\cms\CmsAgreementVersion::where('status', 1)->count()
            : 0;
        if ($enabled > 0) {
            $consents = \app\common\model\cms\CmsAgreementConsent::where('user_id', (int) $user->id)
                ->where('scene', 'register')
                ->count();
            $this->assertGreaterThanOrEqual(1, $consents);
        }
    }

    public function testRegisterWithoutAgreementThrows(): void
    {
        // 强制开启协议开关，验证未勾选同意时注册被拦截
        \think\facade\Config::set(['login' => ['login_agreement' => 1]], null);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('请先阅读并同意用户协议与隐私协议');

        (new UserAccountLogic())->register([
            'account'  => 'reg_' . substr(uniqid(), -6),
            'password' => '123456',
            'terminal' => 'web',
            'terminal' => TerminalEnum::WEB->value,
        ]);
    }

    public function testLoginWithPasswordSucceeds(): void
    {
        $user = $this->makeUser();

        $result = (new UserAccountLogic())->login([
            'account'  => $user->username,
            'password' => '123456',
            'scene'    => UserLoginSceneEnum::ACCOUNT_PASSWORD->value,
            'terminal' => TerminalEnum::WEB->value,
        ]);

        $this->assertArrayHasKey('token', $result);
        $this->assertNotEmpty($result['token']);
        $this->assertSame($user->nickname, $result['nickname']);
    }

    public function testLoginWrongPasswordThrows(): void
    {
        $user = $this->makeUser();

        $this->expectException(BusinessException::class);
        (new UserAccountLogic())->login([
            'account'  => $user->username,
            'password' => 'wrongpass',
            'scene'    => UserLoginSceneEnum::ACCOUNT_PASSWORD->value,
            'terminal' => TerminalEnum::WEB->value,
        ]);
    }

    public function testLoginUnknownAccountThrows(): void
    {
        $this->expectException(BusinessException::class);
        (new UserAccountLogic())->login([
            'account'  => 'no_such_' . substr(uniqid(), -6),
            'password' => '123456',
            'scene'    => UserLoginSceneEnum::ACCOUNT_PASSWORD->value,
            'terminal' => TerminalEnum::WEB->value,
        ]);
    }

    public function testLoginDisabledAccountThrows(): void
    {
        $user = $this->makeUser(['status' => 0]);

        $this->expectException(BusinessException::class);
        (new UserAccountLogic())->login([
            'account'  => $user->username,
            'password' => '123456',
            'scene'    => UserLoginSceneEnum::ACCOUNT_PASSWORD->value,
            'terminal' => TerminalEnum::WEB->value,
        ]);
    }

    public function testLogoutExpiresToken(): void
    {
        $user = $this->makeUser();
        $info = UserTokenService::setToken((int) $user->id, TerminalEnum::WEB->value);
        $token = (string) $info['token'];

        $result = (new UserAccountLogic())->logout([
            'token'    => $token,
            'user_id'  => $user->id,
            'terminal' => TerminalEnum::WEB->value,
        ]);

        $this->assertNotFalse($result);
        $this->assertLessThanOrEqual(datetime(), UserToken::where('token', $token)->value('expire_time'));
    }

    public function testLogoutWithoutTokenReturnsFalse(): void
    {
        $this->assertFalse((new UserAccountLogic())->logout([]));
    }

    public function testResetPasswordUnknownMobileThrows(): void
    {
        $this->expectException(BusinessException::class);
        (new UserAccountLogic())->resetPassword([
            'mobile'   => '19900000000',
            'code'     => '123456',
            'password' => 'newpass888',
        ]);
    }

    public function testResetPasswordRequiresCode(): void
    {
        $user = $this->makeUser(['mobile' => '13900139000']);

        $this->expectException(BusinessException::class);
        (new UserAccountLogic())->resetPassword([
            'mobile'   => '13900139000',
            'code'     => '',
            'password' => 'newpass888',
        ]);
    }

    public function testResetPasswordExpiresTokensAndLogsEvent(): void
    {
        $mobile = '139' . str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);
        $user   = $this->makeUser(['mobile' => $mobile]);
        $info   = UserTokenService::setToken((int) $user->id, TerminalEnum::WEB->value);
        $token  = (string) $info['token'];

        // 直接把验证码写进缓存，避免测试依赖真实短信通道
        Cache::set('sms:code:ZHDLMM:' . $mobile, '123456', 300);

        (new UserAccountLogic())->resetPassword([
            'mobile'   => $mobile,
            'code'     => '123456',
            'password' => 'newpass888',
            'terminal' => TerminalEnum::WEB->value,
        ]);

        $this->assertTrue(verify_password('newpass888', (string) User::find($user->id)->password));
        $this->assertLessThanOrEqual(datetime(), (string) UserToken::where('token', $token)->value('expire_time'));

        $log = UserLog::where('user_id', $user->id)->where('type', UserLogTypeEnum::RESET_PASSWORD->value)->findOrEmpty();
        $this->assertFalse($log->isEmpty());
        $this->assertSame((string) $user->username, (string) $log->username);
        $this->assertSame(TerminalEnum::WEB->value, (string) $log->terminal);
    }

    public function testUpdateUserSetsNicknameAndAvatar(): void
    {
        $user = $this->makeUser();

        $result = (new UserAccountLogic())->updateUser([
            'nickname' => '新昵称',
            'avatar'   => 'uploads/new_avatar.png',
        ], (int) $user->id);

        $this->assertTrue($result);
        $updated = User::find($user->id);
        $this->assertSame('新昵称', $updated->nickname);
        $this->assertStringEndsWith('new_avatar.png', $updated->avatar);
    }

    public function testCenterReturnsFlagsWithoutHashes(): void
    {
        $user = $this->makeUser();

        $center = (new UserAccountLogic())->center([
            'user_id'  => $user->id,
            'terminal' => TerminalEnum::WEB->value,
        ]);

        $this->assertSame($user->username, $center['username']);
        $this->assertTrue($center['has_password']);
        $this->assertArrayNotHasKey('password', $center);
    }

    public function testInfoReturnsDerivedFields(): void
    {
        $user = $this->makeUser();

        $info = (new UserAccountLogic())->info((int) $user->id);

        $this->assertSame($user->username, $info['username']);
        $this->assertArrayHasKey('terminal_desc', $info);
        $this->assertArrayHasKey('status_desc', $info);
        $this->assertArrayHasKey('has_password', $info);
          $this->assertArrayHasKey('version', $info);
        $this->assertArrayNotHasKey('password', $info);
    }

    public function testInfoUnknownUserReturnsEmpty(): void
    {
        $this->assertSame([], (new UserAccountLogic())->info(999999));
    }

    public function testSetInfoUpdatesNickname(): void
    {
        $user = $this->makeUser();

        (new UserAccountLogic())->setInfo((int) $user->id, ['field' => 'nickname', 'value' => '设置昵称']);

        $this->assertSame('设置昵称', User::find($user->id)->nickname);
    }

    public function testSetInfoUpdatesAvatarStripsDomain(): void
    {
        $user = $this->makeUser();

        (new UserAccountLogic())->setInfo((int) $user->id, ['field' => 'avatar', 'value' => 'http://cdn.com/uploads/av.png']);

        $this->assertStringEndsWith('uploads/av.png', User::find($user->id)->avatar);
    }

    public function testSetInfoGenericField(): void
    {
        $user = $this->makeUser();

        (new UserAccountLogic())->setInfo((int) $user->id, ['field' => 'email', 'value' => 'new@example.com']);

        $this->assertSame('new@example.com', User::find($user->id)->email);
    }

    public function testChangePasswordSuccess(): void
    {
        $user = $this->makeUser();

        $result = (new UserAccountLogic())->changePassword([
            'old_password' => '123456',
            'password'     => 'newpass888',
        ], (int) $user->id);

        $this->assertTrue($result);
        $this->assertTrue(verify_password('newpass888', (string) User::find($user->id)->password));
    }

    public function testChangePasswordWrongOldThrows(): void
    {
        $user = $this->makeUser();

        $this->expectException(BusinessException::class);
        (new UserAccountLogic())->changePassword([
            'old_password' => 'wrongold',
            'password'     => 'newpass888',
        ], (int) $user->id);
    }

    public function testChangePasswordMissingOldThrows(): void
    {
        $user = $this->makeUser();

        $this->expectException(BusinessException::class);
        (new UserAccountLogic())->changePassword([
            'password' => 'newpass888',
        ], (int) $user->id);
    }

    public function testBindMobileRequiresCode(): void
    {
        $user = $this->makeUser();

        $this->expectException(BusinessException::class);
        (new UserAccountLogic())->bindMobile([
            'user_id' => $user->id,
            'mobile'  => '13800138000',
            'type'    => 'bind',
            'code'    => '',
        ]);
    }

    public function testBindEmailRequiresCode(): void
    {
        $user = $this->makeUser();

        $this->expectException(BusinessException::class);
        (new UserAccountLogic())->bindEmail([
            'user_id' => $user->id,
            'email'   => 'bind@example.com',
            'type'    => 'bind',
            'code'    => '',
        ]);
    }

}
