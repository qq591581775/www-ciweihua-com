<?php

declare(strict_types=1);

namespace tests\integration\adminapi;

use tests\HttpTestCase;

/**
 * adminapi 统一登录入口（IndexController::account）的免登录行为测试
 *
 * 与 MultiTerminalLoginHttpTest 的分工：那个文件验证四种实体的登录成功 / 失败分支；
 * 这个文件验证「登录动作本身免登录」——这是 IndexController::$noNeedLogin = ['account'] 的契约。
 *
 * 为什么必须用 postAnonymous：HttpTestCase 默认给每条请求注入超级管理员 token，
 * 带着 token 当然能过，无法证明该动作确实被豁免。$noNeedLogin 的唯一判据是
 * BaseController::isExempt()，只有不带 token 的请求才能触发这条路径。
 *
 * 关键对照：同一控制器里 account 免登录、index / clear 不免登录。
 * 缺了这条对照，「登录成功」也可能只是中间件被整体绕过。
 */
class UnifiedLoginHttpTest extends HttpTestCase
{
    private const ACCOUNT_URI = '/adminapi/index/account';

    /**
     * 匿名（无 token）能登录：account 在 $noNeedLogin 里
     *
     * 这条用例是整个免登录契约的正向证明。若 LoginMiddleware 或 isExempt() 出问题，
     * 匿名请求会落到「请求参数缺 token」分支而失败。
     */
    public function testAccountIsExemptFromLogin(): void
    {
        $response = $this->postAnonymous(self::ACCOUNT_URI, [
            'account'  => 'admin',
            'password' => 'admin123',
            'terminal' => 'admin',
        ]);

        $this->assertSuccess($response, '匿名登录应当成功（account 是免登录动作）');
        $this->assertNotEmpty($response['data']['token'], '登录结果应当带回 token');
    }

    /**
     * 负向对照：同一控制器里非免登录动作确实被拦
     *
     * index 与 clear 都不在 $noNeedLogin 里，匿名调用必须落到
     * LoginMiddleware 的「缺 token」分支。这条把上面的成功钉死——
     * 证明放行是 account 的动作豁免，而不是整个控制器 / 整条认证链被跳过。
     */
    public function testNonExemptActionsOnSameControllerAreBlocked(): void
    {
        foreach (['/adminapi/index/index', '/adminapi/index/clear'] as $uri) {
            $response = $this->getAnonymous($uri);

            $this->assertFailed($response, "URI `$uri` 是受保护动作，匿名访问应当失败");
            $this->assertSame('请先登录后再继续操作', $response['msg'], "URI `$uri` 的失败原因不对");
        }
    }

    /**
     * 登录拿到的 token 属于正确实体：匿名登录 → 用返回的 token 访问受保护接口
     *
     * 这条把「登录成功」与「凭证可用」接起来。HttpTestCase 恒定注入超管 token，
     * 直接用 get() 成功只能证明 harness 的 token 有效，说明不了被测逻辑——
     * 故用 getWithToken 换成登录结果里那个 token。
     *
     * 若终端到实体实体的路由有错（如把 merchant_admin 登录写进 admin 缓存），
     * 这里取不到身份而失败。
     */
    public function testReturnedTokenIsUsable(): void
    {
        $login = $this->postAnonymous(self::ACCOUNT_URI, [
            'account'  => 'admin',
            'password' => 'admin123',
            'terminal' => 'admin',
        ]);

        $this->assertSuccess($login);

        $token = (string) ($login['data']['token'] ?? '');
        $this->assertNotEmpty($token, '登录结果应当带回 token');

        // index 是受保护动作：匿名会被拦，带对 token 必须放行
        $response = $this->getWithToken('/adminapi/index/index', $token);

        $this->assertSuccess($response, '登录返回的 token 应当可用于受保护动作');
    }

    /**
     * 用户侧终端走 api 模块的 user 账户，不能在 adminapi 登录
     *
     * 账户体系只有 admin 与 user 两张表：C 端终端的 loginEntity() 返回 'user'，
     * account() 直接以 apiPrefix() 判拒，避免有人拿 admin 账号从 C 端入口登录。
     */
    public function testConsumerTerminalIsRejected(): void
    {
        foreach (['web', 'weapp', 'official', 'h5', 'ios', 'android'] as $terminal) {
            $response = $this->postAnonymous(self::ACCOUNT_URI, [
                'account'  => 'admin',
                'password' => 'admin123',
                'terminal' => $terminal,
            ]);

            $this->assertFailed($response, "终端 {$terminal} 不应支持 adminapi 登录");
            $this->assertStringContainsString('该终端请使用用户端登录', $response['msg'], "终端 {$terminal} 的失败原因不对");
        }
    }
}
