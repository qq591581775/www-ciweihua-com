<?php

declare(strict_types=1);

namespace tests;

use app\common\logic\admin\AdminTokenLogic;
use app\common\model\admin\AdminToken;
use think\App;
use think\facade\Db;

/**
 * HTTP 集成测试基类
 *
 * 通过 ThinkPHP Http 内核发起真实请求，走完 Init→RateLimit→RequestLock→Login→Auth→AdminLog 全链路中间件，
 * 验证控制器 → 验证器 → Logic → Model → 数据库的端到端行为。
 *
 * 每个测试方法仍开启事务并在 tearDown 回滚，测试数据不污染数据库；
 * 但超级管理员 token 在第一个测试生成后常驻（Redis 缓存 + admin_token 表），用于后续所有请求鉴权。
 */
abstract class HttpTestCase extends TestCase
{
    /** 超级管理员 token（跨测试复用，避免每条用例都换发） */
    protected static ?string $token = null;

    /** 最近一次请求的 HTTP 状态码（body 之外验证状态码约定用） */
    protected int $lastStatus = 200;

    /** 应用实例 */
    protected App $app;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app = app();
        // 多应用中间件通过 SCRIPT_FILENAME 判断入口名：phpunit 会被当成应用名，
        // 必须指向 public/index.php 让脚本名落在白名单（index/router/think）内，
        // 后续才会按 URL 首段（adminapi/api）自动识别应用。
        $_SERVER['SCRIPT_FILENAME'] = $this->app->getRootPath() . 'public' . DIRECTORY_SEPARATOR . 'index.php';
        // 每条用例都换发，而不是只在首测生成一次：登录类用例会换发 admin_id=1 的令牌并
        // 删掉旧串（AdminTokenLogic::setToken），常驻单枚 token 会被顺手作废，其后用例全线超时。
        // 每条用例在自己事务内换发，拿到的一定是最新且缓存里存在的串，与前面跑过谁无关。
        self::$token = $this->generateToken();
    }

    /**
     * 为超级管理员（id=1）生成 token
     *
     * 在事务内调用 setToken 会写入 admin_token 表（回滚后消失），
     * 但 AdminTokenCache 已把 adminInfo 写入 Redis，LoginMiddleware 读缓存即可放行。
     */
    protected function generateToken(): string
    {
        // 同一终端允许多会话，不能再按 admin_id + terminal 取「最新 token 所在行」，
        // 直接用本次换发返回的令牌信息
        $tokenInfo = AdminTokenLogic::setToken(1, 1);

        return (string) ($tokenInfo['token'] ?? '');
    }

    /**
     * 发起 GET 请求
     *
     * @param string $uri    路径，如 /adminapi/cms.tag/lists
     * @param array  $params 查询参数
     * @return array 解码后的 JSON 响应
     */
    protected function get(string $uri, array $params = []): array
    {
        return $this->request('GET', $uri, $params);
    }

    /**
     * 发起 POST 请求
     *
     * @param string $uri    路径，如 /adminapi/cms.tag/add
     * @param array  $params 表单参数
     * @return array 解码后的 JSON 响应
     */
    protected function post(string $uri, array $params = []): array
    {
        return $this->request('POST', $uri, $params);
    }

    /**
     * 发起 POST 请求但**不注入** token
     *
     * 本基类默认给每条请求注入超级管理员 token，所以「登录成功」无法证明该动作确实免登录——
     * 带着 token 也能过。验证 $noNeedLogin 豁免时得用这个：拿空 token 头发请求。
     *
     * @param string $uri    路径
     * @param array  $params 表单参数
     * @return array 解码后的 JSON 响应
     */
    protected function postAnonymous(string $uri, array $params = []): array
    {
        return $this->request('POST', $uri, $params, true);
    }

    /**
     * 发起 GET 请求但**不注入** token（说明见 postAnonymous）
     */
    protected function getAnonymous(string $uri, array $params = []): array
    {
        return $this->request('GET', $uri, $params, true);
    }

    /**
     * 发起 GET 请求并注入**指定** token
     *
     * 本基类恒定注入超级管理员 token，验证「登录返回的凭证可用」时必须换成登录结果里
     * 那个 token——否则成功只说明 harness 的 token 有效，说明不了被测逻辑。
     *
     * @param string $uri    路径
     * @param string $token  要使用的 token
     * @param array  $params 查询参数
     * @return array 解码后的 JSON 响应
     */
    protected function getWithToken(string $uri, string $token, array $params = []): array
    {
        return $this->request('GET', $uri, $params, false, $token);
    }

    /**
     * 发起请求并返回解码后的 JSON
     *
     * @param bool   $anonymous 为 true 时不注入 token 头
     * @param string $token     显式指定的 token，优先于本类的常驻 token
     */
    protected function request(
        string $method,
        string $uri,
        array $params = [],
        bool $anonymous = false,
        string $token = ''
    ): array {
        $server = [
            'REQUEST_URI'    => $uri,
            'REQUEST_METHOD' => $method,
            'HTTP_HOST'      => 'localhost',
        ];
        // 补齐真实 SAPI 才会有的服务器信息。真实 web 服务器下这些键一定存在，
        // CLI 环境（PHPUnit）没有，而 SysConfigLogic::workbench() 等接口直接读
        // $_SERVER['SERVER_SOFTWARE']，不补就抛「Undefined array key」。
        // 两处都要写：$_SERVER 供业务代码直接读的超全局变量；$server 供 $request->server()。
        foreach (
            [
                'SERVER_SOFTWARE' => 'nginx',
                'SERVER_NAME'     => 'localhost',
                'SERVER_PORT'     => '443',
                'SERVER_ADDR'     => '127.0.0.1',
                'REMOTE_ADDR'     => '127.0.0.1',
                'HTTP_USER_AGENT' => 'phpunit',
                'HTTP_ACCEPT'     => 'application/json',
            ] as $key => $value
        ) {
            $_SERVER[$key] = $_SERVER[$key] ?? $value;
            $server[$key]   = $_SERVER[$key];
        }
        if ('POST' === $method) {
            $server['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';
        }

        // 每次请求新建 Request 实例（newInstance=true），避免容器内共享实例
        // 缓存的 method / content / pathinfo 污染下一条请求。
        $request = $this->app->make('request', [], true);
        $request = $request->withServer($server);
        // 匿名请求不注入 token，用于验证 $noNeedLogin 豁免确实生效；
        // 显式传入 token 时用它覆盖常驻 token（验证登录返回的凭证）
        $header = $anonymous ? '' : ($token !== '' ? $token : (self::$token ?? ''));
        $request = $request->withHeader(['token' => $header]);

        // Http 内核在多次 run() 间缓存 name/path/isBind，导致多应用解析
        // 沿用上一次结果、不走 URL 首段识别。每次请求前重置这些属性。
        $http = $this->app->http;
        foreach (['name', 'path', 'routePath'] as $prop) {
            // PHP 8.1+ 起 ReflectionProperty 默认可访问，setAccessible 已废弃（8.5 直接报警）
            $ref = new \ReflectionProperty($http, $prop);
            $ref->setValue($http, null);
        }
        $ref = new \ReflectionProperty($http, 'isBind');
        $ref->setValue($http, false);

        if ('GET' === $method) {
            $request = $request->withGet($params);
        } else {
            // RequestLockMiddleware 按「IP + 路由 + 请求体摘要」加锁，8 秒内同体请求被拦截。
            // 注入唯一 _t 让每条用例的锁键互不相同，避免上一条用例的锁残留误伤本条。
            // 验证器用 only() 限定字段，_t 会被自动剥离，不影响业务校验。
            $params['_t'] = microtime(true) . mt_rand();
            $request = $request->withPost($params);
            // getContent() 读的是 php://input（构造时一次性读入并缓存到 $content），
            // withPost 不改它，必须同步 withInput 并重置缓存让锁键随 _t 变化。
            $request = $request->withInput(http_build_query($params));
            $ref = new \ReflectionProperty($request, 'content');
            $ref->setValue($request, null);
        }

        $response = $this->app->http->run($request);
        $this->lastStatus = $response->getCode();
        $body             = $response->getContent();

        $decoded = json_decode($body, true);
        if (null === $decoded) {
            $this->fail("响应不是合法 JSON：" . substr($body, 0, 500));
        }
        if (!is_array($decoded)) {
            $this->fail("响应 JSON 不是对象：" . substr($body, 0, 500));
        }

        return $decoded;
    }

    /**
     * 断言接口返回成功（code=0）
     */
    protected function assertSuccess(array $response, string $message = ''): void
    {
        $this->assertSame(
            0,
            $response['code'] ?? null,
            $message ?: "期望成功响应，实际：" . json_encode($response, JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * 断言接口返回失败（code!=0）
     */
    protected function assertFailed(array $response, string $message = ''): void
    {
        $this->assertNotSame(
            0,
            $response['code'] ?? 0,
            $message ?: "期望失败响应，实际：" . json_encode($response, JSON_UNESCAPED_UNICODE)
        );
    }
}
