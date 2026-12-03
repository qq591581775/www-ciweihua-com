<?php

declare(strict_types=1);

namespace tests\integration;

use tests\HttpTestCase;

/**
 * ExceptionHandle 的 HTTP 状态码约定（跨模块契约，与被测模块无关，留在 tests 根）
 *
 * ExceptionHandle 只统一 body 为 JSON 信封，**保留真实 HTTP 状态码**：
 * 404 / 500 等按语义返回，成败由状态码 + body 里的 code 双通道承载。
 * 每个分支用一个真实 URI 触发，直接读 lastStatus 验证状态码、读 body 验证 code。
 */
class HttpStatus200Test extends HttpTestCase
{
    /**
     * 404 路径：不存在的路径 → HTTP 404 + 业务码 10002
     */
    public function testNotFoundIsHttpStatus404WithCode10002(): void
    {
        $resp = $this->get('/adminapi/no.such/nothing');

        $this->assertSame(404, $this->lastStatus, '404 路径的 HTTP 状态码应为 404');
        $this->assertSame(10002, (int) $resp['code']);
    }

    /**
     * 参数校验异常：缺必填参数 → HTTP 200 + 业务码 10001
     *
     * 用免登录的 cms.guestbook/add 触发，不带 token 也能走到验证器，
     * 证明 ValidateException 保留 200（参数错误不是服务端故障）。
     */
    public function testValidateErrorIsHttpStatus200WithCode10001(): void
    {
        $resp = $this->postAnonymous('/api/cms.guestbook/add', []);

        $this->assertSame(200, $this->lastStatus, '参数错误的 HTTP 状态码应为 200');
        $this->assertSame(10001, (int) $resp['code']);
    }

    /**
     * 成功响应：正常接口为 HTTP 200
     */
    public function testSuccessIsAlsoHttpStatus200(): void
    {
        $resp = $this->get('/api');

        $this->assertSame(200, $this->lastStatus, '成功响应的 HTTP 状态码应为 200');
        $this->assertSame(0, (int) $resp['code']);
    }
}
