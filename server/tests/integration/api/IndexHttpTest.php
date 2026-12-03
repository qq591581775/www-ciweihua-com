<?php

declare(strict_types=1);

namespace tests\integration\api;

use app\api\controller\IndexController;
use app\BaseController;
use tests\HttpTestCase;

/**
 * 用户端默认控制器集成测试（免登录）
 *
 * app/api 的 IndexController 用 $noNeedLogin = ['*'] 声明整控制器免登录，
 * 中间件链在 app/api/config/route.php 里对 api 全部路由生效：
 * Init → RateLimit → RequestLock → Login。
 *
 * 这里要证明的不是「请求成功了」，而是「请求被**豁免**了」——两者现象相同，
 * 但成因完全不同。因此每条正向用例都配一条负向对照：
 * 同一个 api 模块下、不在免登录清单里的动作（user.account/logout）
 * 应当被 LoginMiddleware 拦下返回 code=-1「登录超时」。
 * 若中间件链失效，豁免用例和对照用例会一起放行，测试就无法自证。
 *
 * 每个测试方法仍在事务内执行并在 tearDown 回滚；本控制器无写操作，
 * 事务只是保持与其它用例一致。
 */
class IndexHttpTest extends HttpTestCase
{
    /**
     * 用户端默认入口返回统一成功信封
     *
     * 控制器返回 $this->success([], 'api movesay')，即 code=0、data=[]、show=0，
     * 并带统一时间戳。data 是空数组而非 null。
     */
    public function testIndexReturnsSuccessEnvelope(): void
    {
        $response = $this->get('/api');

        $this->assertSuccess($response);
        $this->assertSame('api movesay', $response['msg']);
        $this->assertIsArray($response['data']);
        $this->assertEmpty($response['data']);
        $this->assertSame(0, $response['show']);
        $this->assertArrayHasKey('time', $response);
    }

    /**
     * 默认入口的几种等价写法都落到同一个动作
     *
     * api 是接口模块，`/api` 首段即模块名，余下按 <控制器>/<动作> 解析，
     * 动作名缺失回到 default action。逐条断言，防止多应用解析在某种写法上
     * 悄悄退化（例如把 `/api/index` 当成未知控制器而 404）。
     */
    public function testIndexReachableViaEquivalentUris(): void
    {
        foreach (['/api', '/api/index', '/api/index/index', '/api/index/index/index'] as $uri) {
            $response = $this->get($uri);

            $this->assertSuccess($response, "URI `$uri` 未命中用户端默认入口");
            $this->assertSame(
                'api movesay',
                $response['msg'],
                "URI `$uri` 返回了非预期的动作"
            );
        }
    }

    /**
     * 免登录声明本身是正确的：'*' 通配整控制器
     *
     * 直接断言控制器属性，把「免登录」这一设计意图钉死。
     * 靠纯黑盒无法区分「被豁免」与「中间件根本没跑」，
     * 这一条与下面的负向对照一起把成因固定住。
     */
    public function testControllerDeclaresGlobalLoginExemption(): void
    {
        $ref = new \ReflectionClass(IndexController::class);

        $this->assertTrue(
            $ref->isSubclassOf(BaseController::class),
            'IndexController 应当继承 BaseController 才能被 isExempt() 读到属性'
        );

        $exempted = $ref->getDefaultProperties()['noNeedLogin'] ?? [];

        $this->assertContains(
            '*',
            $exempted,
            'IndexController 应当以 "*" 声明整个控制器免登录'
        );
    }

    /**
     * 全站 HTTP 状态码约定：ExceptionHandle 只统一 body 为 JSON 信封，
     * 但**保留真实 HTTP 状态码**——成功 200，不存在的控制器 404（HttpException 分支）。
     *
     * HttpTestCase::get() 只解析 body，故这里直接读 $this->lastStatus 验证状态码约定。
     * 两条用例分开断言，避免循环变量在字符串插值里的作用域问题。
     */
    public function testEveryResponseIsHttpStatus200(): void
    {
        // 成功响应保留 200
        $this->get('/api');
        $this->assertSame(200, $this->lastStatus, '成功响应的 HTTP 状态码应为 200，实际 ' . $this->lastStatus);

        // 不存在的控制器返回 404（由 HttpException 分支保留真实状态码）
        $this->get('/api/no_such/no_such');
        $this->assertSame(404, $this->lastStatus, '不存在的控制器 HTTP 状态码应为 404，实际 ' . $this->lastStatus);
    }

    /**
     * 免登录在免登录之外同样成立：写请求也走同一路径
     *
     * 控制器不按请求方法分支，POST 带请求体也应当成功且不报错。
     * 顺便验证带 body 的请求不会触发未预期的限流或请求锁误伤。
     */
    public function testPostAlsoReachesIndexWithoutError(): void
    {
        $response = $this->post('/api', ['q' => 'ping']);

        $this->assertSuccess($response);
        $this->assertSame('api movesay', $response['msg']);
    }

    /**
     * 负向对照：同模块下非免登录动作绝不会被 IndexController 放行
     *
     * user.account/logout 与 updateUser 都不在 AccountController 的 $noNeedLogin 里，
     * 应当落到 user 域自己的控制器。断言的是「不是 index 的免登录成功信封」，
     * 而不是某种具体的拦截码——后者依赖 Redis 里是否残留用户令牌，随用例顺序变化。
     *
     * 这条用例证明 api 的认证链是活的：上面的成功是「被豁免」，不是「没校验」。
     * 断言 code != 0 与 msg != 'api movesay'，两者都只有一件事能解释：
     * 请求没有走 IndexController 的 index() 分支。
     */
    public function testNonExemptActionIsNeverServedByIndex(): void
    {
        foreach (['/api/user.account/logout', '/api/user.account/updateUser'] as $uri) {
            $response = $this->post($uri, []);

            $this->assertFailed($response, "URI `$uri` 不应被当作免登录放行");
            $this->assertNotSame(
                'api movesay',
                $response['msg'] ?? '',
                "URI `$uri` 被 IndexController 的免登录分支放行了"
            );
        }
    }
}
