<?php

declare(strict_types=1);

namespace tests\unit\app;

use app\BaseValidate;
use tests\TestCase;
use think\exception\ValidateException;

/**
 * app/BaseValidate.php 测试
 *
 * 覆盖：公共默认规则合并、get/post 请求方式校验、goCheck 切面验证、all 字段裁剪。
 */
class BaseValidateTest extends TestCase
{
    /**
     * 构造可用的匿名验证器实例
     */
    private function makeValidate(): BaseValidate
    {
        $v = new class extends BaseValidate {
            /**
             * 验证规则
             *
             * @var array
             */
            protected $rule = [
                'mobile' => 'require|mobile',
            ];
        };
        $v->setRequest(app('request'));

        return $v;
    }

    /**
     * 构造：公共默认规则（page_no/page_size/sort_order）已合并
     */
    public function testConstructorMergesBaseRule(): void
    {
        $v = $this->makeValidate();

        // page_no 默认规则 integer|gt:0 生效
        $this->assertTrue($v->check(['mobile' => '13800138000', 'page_no' => 2]));
        // page_size 超界校验失败
        $this->assertFalse($v->check(['mobile' => '13800138000', 'page_size' => 200]));
    }

    /**
     * get：GET 请求方式通过
     */
    public function testGet(): void
    {
        $v = $this->makeValidate();
        app('request')->setMethod('GET');

        $this->assertSame($v, $v->get());
        $this->assertSame('GET', $v->method);
    }

    /**
     * get：非 GET 请求抛 ValidateException
     */
    public function testGetWrongMethod(): void
    {
        app('request')->setMethod('POST');

        $this->expectException(ValidateException::class);
        $this->makeValidate()->get();
    }

    /**
     * post：POST 请求方式通过
     */
    public function testPost(): void
    {
        $v = $this->makeValidate();
        app('request')->setMethod('POST');

        $this->assertSame($v, $v->post());
        $this->assertSame('POST', $v->method);
    }

    /**
     * post：非 POST 请求抛 ValidateException
     */
    public function testPostWrongMethod(): void
    {
        app('request')->setMethod('GET');

        $this->expectException(ValidateException::class);
        $this->makeValidate()->post();
    }

    /**
     * goCheck：GET 模式从 query 参数读取并验证通过
     */
    public function testGoCheckGetPass(): void
    {
        $v = $this->makeValidate();
        app('request')->setMethod('GET');
        $v->get();
        app('request')->withGet(['mobile' => '13800138000']);

        $params = $v->goCheck();
        $this->assertSame(['mobile' => '13800138000'], $params);
    }

    /**
     * goCheck：GET 模式验证失败抛 ValidateException
     */
    public function testGoCheckGetFail(): void
    {
        app('request')->setMethod('GET');
        $v = $this->makeValidate();
        $v->get();
        app('request')->withGet(['mobile' => '']);

        $this->expectException(ValidateException::class);
        $v->goCheck();
    }

    /**
     * goCheck：POST 模式从 body 读取并验证通过
     */
    public function testGoCheckPostPass(): void
    {
        $v = $this->makeValidate();
        app('request')->setMethod('POST');
        $v->post();
        app('request')->withPost(['mobile' => '13800138000']);

        $params = $v->goCheck();
        $this->assertSame(['mobile' => '13800138000'], $params);
    }

    /**
     * goCheck：合并 validateData 参数
     */
    public function testGoCheckMergeData(): void
    {
        $v = $this->makeValidate();
        app('request')->setMethod('GET');
        $v->get();
        app('request')->withGet([]);

        $params = $v->goCheck(null, ['mobile' => '13800138000']);
        $this->assertSame(['mobile' => '13800138000'], $params);
    }

    /**
     * all：只验证规则内的字段，多余字段被忽略
     */
    public function testAll(): void
    {
        $v = $this->makeValidate();
        $only = $v->all();

        $this->assertTrue($only->check(['mobile' => '13800138000']));
        // unknown 不在 only 字段内，被忽略，不影响校验结果
        $this->assertTrue($only->check(['mobile' => '13800138000', 'unknown' => 'x']));
    }
}
