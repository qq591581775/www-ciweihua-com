<?php

declare(strict_types=1);

namespace tests\integration\index;

use tests\HttpTestCase;

/**
 * 站点入口控制器集成测试
 *
 * app/index 是多应用的 default_app（config/app.php 的 default_app），
 * 不连库、不写业务、没有登录中间件，整个模块只有一个 IndexController@index。
 * 它同时是「首段识别不出模块名」时的兜底落点：
 *
 *   - `/`、`/index`、`/index/index`、`/index/index/index` 都命中 index()。
 *     首段缺省回落 default_app；首段是 `index` 时按 <控制器>/<动作> 解析，
 *     动作名缺失也回到 default action。四种写法殊途同归。
 *   - `/admin`、`/web`、`/wap`、`/foo`、`/foo/bar` 找不到同名控制器，
 *     由 ExceptionHandle 统一转成 code=10002「接口不存在」的 JSON，
 *     不会吐框架自带的 HTML 错误页。
 *
 * 每个测试方法仍在事务内执行并在 tearDown 回滚；本控制器无写操作，
 * 事务只是保持与其它用例一致。
 */
class IndexHttpTest extends HttpTestCase
{
    /**
     * 站点首页返回统一成功信封
     *
     * 控制器返回 $this->success([], 'index movesay')，即 code=0、data=[]、show=0，
     * 并带统一时间戳。data 是空数组而非 null，前端据此判断首页可用。
     */
    public function testIndexReturnsSuccessEnvelope(): void
    {
        $response = $this->get('/');

        $this->assertSuccess($response);
        $this->assertSame('index movesay', $response['msg']);
        $this->assertIsArray($response['data']);
        $this->assertEmpty($response['data']);
        $this->assertSame(0, $response['show']);
        $this->assertArrayHasKey('time', $response);
    }

    /**
     * 首页的几种等价写法都落到同一个动作
     *
     * index 是 default_app，首段为空、首段为 `index`、以及动作名缺省
     * 三种写法最终都进 IndexController@index。逐条断言，防止多应用解析
     * 在某一种写法上悄悄退化（例如把 `/index` 当成未知应用名）。
     */
    public function testIndexReachableViaEquivalentUris(): void
    {
        foreach (['/', '/index', '/index/index', '/index/index/index'] as $uri) {
            $response = $this->get($uri);

            $this->assertSuccess($response, "URI `$uri` 未命中站点首页");
            $this->assertSame(
                'index movesay',
                $response['msg'],
                "URI `$uri` 返回了非预期的动作"
            );
        }
    }

    /**
     * 未知首段返回 JSON 404，而不是框架错误页
     *
     * index 模块下只有 IndexController，`/admin`、`/web`、`/wap` 这类首段
     * 既识别不到对应模块、也找不到同名控制器，应当由 ExceptionHandle 统一成
     * code=10002「接口不存在」。同时验证两件事：不报错、以及不会回吐 HTML。
     */
    public function testUnknownUriReturnsJson404(): void
    {
        foreach (['/admin', '/web', '/wap', '/foo', '/foo/bar'] as $uri) {
            $response = $this->get($uri);

            $this->assertSame(
                10002,
                $response['code'] ?? null,
                "URI `$uri` 未返回「接口不存在」的业务码"
            );
            $this->assertSame('接口不存在', $response['msg'], "URI `$uri`");
        }
    }

    /**
     * 首页是只读的，POST 同样落到 index() 且不报错
     *
     * 控制器不按请求方法分支，所以带请求体的 POST 也走同一路径，
     * 顺带确认带 body 的请求不会触发未预期的报错。
     */
    public function testPostAlsoReachesIndexWithoutError(): void
    {
        $response = $this->post('/', ['q' => 'ping']);

        $this->assertSuccess($response);
        $this->assertSame('index movesay', $response['msg']);
    }
}
