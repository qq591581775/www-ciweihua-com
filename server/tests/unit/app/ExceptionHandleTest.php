<?php

declare(strict_types=1);

namespace tests\unit\app;

use app\common\enum\CodeEnum;
use app\common\exception\BusinessException;
use app\common\exception\ResponseException;
use app\ExceptionHandle;
use tests\TestCase;
use think\exception\HttpException;
use think\exception\ValidateException;
use think\facade\Env;

/**
 * app/ExceptionHandle.php 测试
 *
 * 覆盖：各类异常统一转 JSON 响应（code/show/msg/data/time）。
 * 统一将 APP_DEBUG 置为生产态，避免调试信息附加导致断言不稳定。
 */
class ExceptionHandleTest extends TestCase
{
    /**
     * 构造异常处理器
     */
    private function makeHandle(): ExceptionHandle
    {
        return new ExceptionHandle(app());
    }

    /**
     * 每个测试固定生产态，结束后还原
     */
    protected function setUp(): void
    {
        parent::setUp();
        Env::set('APP_DEBUG', false);
    }

    protected function tearDown(): void
    {
        Env::set('APP_DEBUG', true);
        parent::tearDown();
    }

    /**
     * render：ValidateException → 参数错误
     */
    public function testRenderValidateException(): void
    {
        $response = $this->makeHandle()->render(app('request'), new ValidateException('手机号格式错误'));

        $data = $response->getData();
        $this->assertSame(CodeEnum::PARAM_ERROR->value, $data['code']);
        $this->assertSame('手机号格式错误', $data['msg']);
        $this->assertSame(200, $response->getCode());
        $this->assertSame(1, $data['show']);
    }

    /**
     * render：BusinessException → 按自带 code/show
     */
    public function testRenderBusinessException(): void
    {
        $e = new BusinessException('库存不足', CodeEnum::STOCK_INSUFFICIENT->value, 1);

        $response = $this->makeHandle()->render(app('request'), $e);

        $data = $response->getData();
        $this->assertSame(CodeEnum::STOCK_INSUFFICIENT->value, $data['code']);
        $this->assertSame('库存不足', $data['msg']);
        $this->assertSame(200, $response->getCode());
    }

    /**
     * render：ResponseException → 带 data 返回
     */
    public function testRenderResponseException(): void
    {
        $e = new ResponseException('操作成功', 0, 0, ['id' => 9]);

        $response = $this->makeHandle()->render(app('request'), $e);

        $data = $response->getData();
        $this->assertSame(0, $data['code']);
        $this->assertSame('操作成功', $data['msg']);
        $this->assertSame(0, $data['show']);
        $this->assertSame(['id' => 9], $data['data']);
    }

    /**
     * render：DataNotFoundException → 404 数据不存在
     */
    public function testRenderDataNotFound(): void
    {
        $response = $this->makeHandle()->render(
            app('request'),
            new \think\db\exception\DataNotFoundException('no row')
        );

        $data = $response->getData();
        $this->assertSame(CodeEnum::NOT_FOUND->value, $data['code']);
        $this->assertSame('数据不存在', $data['msg']);
        $this->assertSame(404, $response->getCode());
    }

    /**
     * render：HttpException 404 → 接口不存在
     */
    public function testRenderHttp404(): void
    {
        $request  = app('request')->withHeader(['accept' => 'application/json']);
        $response = $this->makeHandle()->render($request, new HttpException(404));

        $data = $response->getData();
        $this->assertSame(CodeEnum::NOT_FOUND->value, $data['code']);
        $this->assertSame('接口不存在', $data['msg']);
        $this->assertSame(404, $response->getCode());
    }

    /**
     * render：HttpException 403 → 没有访问权限
     */
    public function testRenderHttp403(): void
    {
        $response = $this->makeHandle()->render(app('request'), new HttpException(403));

        $data = $response->getData();
        $this->assertSame(CodeEnum::FORBIDDEN->value, $data['code']);
        $this->assertSame('没有访问权限', $data['msg']);
        $this->assertSame(403, $response->getCode());
    }

    /**
     * render：HttpException 405 → 请求方式不允许
     */
    public function testRenderHttp405(): void
    {
        $response = $this->makeHandle()->render(app('request'), new HttpException(405));

        $data = $response->getData();
        $this->assertSame(CodeEnum::ERROR->value, $data['code']);
        $this->assertSame('请求方式不允许', $data['msg']);
        $this->assertSame(405, $response->getCode());
    }

    /**
     * render：HttpException 429 → 请求过于频繁
     */
    public function testRenderHttp429(): void
    {
        $response = $this->makeHandle()->render(app('request'), new HttpException(429));

        $data = $response->getData();
        $this->assertSame(CodeEnum::TOO_MANY_REQUESTS->value, $data['code']);
        $this->assertSame('请求过于频繁，请稍后再试', $data['msg']);
        $this->assertSame(429, $response->getCode());
    }

    /**
     * render：DuplicateException → 数据已存在
     */
    public function testRenderDuplicateException(): void
    {
        $response = $this->makeHandle()->render(
            app('request'),
            new \think\db\exception\DuplicateException(new \PDOException('duplicate key'))
        );

        $data = $response->getData();
        $this->assertSame(CodeEnum::DATA_EXISTS->value, $data['code']);
        $this->assertSame('该信息已被使用，请更换', $data['msg']);
        $this->assertSame(200, $response->getCode());
    }

    /**
     * render：普通异常 → 500 服务器繁忙
     */
    public function testRenderGenericException(): void
    {
        $response = $this->makeHandle()->render(app('request'), new \RuntimeException('boom'));

        $data = $response->getData();
        $this->assertSame(CodeEnum::ERROR->value, $data['code']);
        $this->assertSame('服务器繁忙，请稍后重试', $data['msg']);
        $this->assertSame(500, $response->getCode());
        $this->assertSame([], $data['data']);
    }

    /**
     * render：HttpResponseException → 原样放行
     */
    public function testRenderHttpResponseException(): void
    {
        $original = json(['code' => 0, 'msg' => 'ok']);
        $e = new \think\exception\HttpResponseException($original);

        $response = $this->makeHandle()->render(app('request'), $e);

        $this->assertSame($original, $response);
    }
}
