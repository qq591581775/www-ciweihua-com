<?php

declare(strict_types=1);

namespace tests\unit\app;

use app\api\controller\sys\SiteController;
use app\BaseController;
use app\common\enum\CodeEnum;
use app\common\enum\sys\SmsSceneEnum;
use think\App;
use think\facade\Config;
use think\response\Json;
use tests\TestCase;

/**
 * app/BaseController.php 测试
 *
 * 覆盖：success / error 响应结构、validate 数组规则与验证器场景、controllerClass /
 * controllerName / isExempt 的类名解析与豁免逻辑。
 * 测试环境 App 未走 MultiApp，namespace 默认为 app，需按分支临时切换后还原。
 */
class BaseControllerTest extends TestCase
{
    /**
     * 构造一个可用的匿名控制器实例
     */
    private function makeController(): BaseController
    {
        return new class (app()) extends BaseController {
            /**
             * 暴露受保护的 validate 方法供测试调用
             */
            public function callValidate(array $data, array|string $validate, array $message = [], bool $batch = false): mixed
            {
                return $this->validate($data, $validate, $message, $batch);
            }

            /**
             * 暴露受保护的 success 方法供测试调用
             */
            public function callSuccess(mixed $data = [], string $msg = 'success', int $show = 0): Json
            {
                return $this->success($data, $msg, $show);
            }

            /**
             * 暴露受保护的 error 方法供测试调用
             */
            public function callError(string $msg = 'error'): Json
            {
                return $this->error($msg);
            }
        };
    }

    /**
     * 切换 App namespace 并在测试后还原
     */
    private function withNamespace(string $namespace, callable $fn): mixed
    {
        $app = app();
        $old = $app->getNamespace();
        try {
            $app->setNamespace($namespace);

            return $fn();
        } finally {
            $app->setNamespace($old);
        }
    }

    /**
     * success：code=0、msg、data、show 完整结构
     */
    public function testSuccess(): void
    {
        $response = $this->makeController()->callSuccess(['id' => 1], '保存成功', 1);

        $this->assertInstanceOf(Json::class, $response);
        $data = $response->getData();
        $this->assertSame(CodeEnum::SUCCESS->value, $data['code']);
        $this->assertSame('保存成功', $data['msg']);
        $this->assertSame(['id' => 1], $data['data']);
        $this->assertSame(1, $data['show']);
        $this->assertNotEmpty($data['time']);
    }

    /**
     * error：code=1、data 为空、show=1
     */
    public function testError(): void
    {
        $response = $this->makeController()->callError('出错了');

        $this->assertInstanceOf(Json::class, $response);
        $data = $response->getData();
        $this->assertSame(CodeEnum::ERROR->value, $data['code']);
        $this->assertSame('出错了', $data['msg']);
        $this->assertSame([], $data['data']);
        $this->assertSame(1, $data['show']);
    }

    /**
     * validate：数组规则通过返回 true
     */
    public function testValidateArrayRulePass(): void
    {
        $result = $this->makeController()->callValidate(
            ['mobile' => '13800138000'],
            ['mobile' => 'require|mobile']
        );

        $this->assertTrue($result);
    }

    /**
     * validate：数组规则失败抛 ValidateException
     */
    public function testValidateArrayRuleFail(): void
    {
        $this->expectException(\think\exception\ValidateException::class);
        $this->makeController()->callValidate(
            ['mobile' => ''],
            ['mobile' => 'require|mobile']
        );
    }

    /**
     * validate：字符串验证器（含场景）通过
     *
     * 验证器带子目录（app\common\validate\sys\），字符串分支按完整命名空间解析。
     */
    public function testValidateValidatorScenePass(): void
    {
        $result = $this->makeController()->callValidate(
            ['mobile' => '13800138000', 'scene' => SmsSceneEnum::LOGIN->value],
            '\\app\\common\\validate\\sys\\SmsValidate.sendCode'
        );

        $this->assertTrue($result);
    }

    /**
     * validate：字符串验证器（含场景）失败抛 ValidateException
     */
    public function testValidateValidatorSceneFail(): void
    {
        $this->expectException(\think\exception\ValidateException::class);
        $this->makeController()->callValidate(
            ['mobile' => '', 'scene' => SmsSceneEnum::LOGIN->value],
            '\\app\\common\\validate\\sys\\SmsValidate.sendCode'
        );
    }

    /**
     * validate：批量验证返回错误信息
     */
    public function testValidateBatchFail(): void
    {
        $this->expectException(\think\exception\ValidateException::class);
        $this->makeController()->callValidate(
            ['mobile' => '', 'scene' => ''],
            ['mobile' => 'require', 'scene' => 'require'],
            [],
            true
        );
    }

    /**
     * controllerClass：空控制器名返回 null
     */
    public function testControllerClassEmpty(): void
    {
        $request = app('request')->withServer([]);
        $request->setController('');

        $this->assertNull(BaseController::controllerClass($request));
    }

    /**
     * controllerClass：核心控制器按当前 namespace 解析
     */
    public function testControllerClassCore(): void
    {
        $this->withNamespace('app\\api', function () {
            $request = app('request');
            $request->setController('sys.Site');

            $this->assertSame(SiteController::class, BaseController::controllerClass($request));
        });
    }

    /**
     * controllerClass：已带 Controller 后缀的类名直接解析
     */
    public function testControllerClassWithSuffix(): void
    {
        $this->withNamespace('app\\api', function () {
            $request = app('request');
            $request->setController('sys.SiteController');

            $this->assertSame(SiteController::class, BaseController::controllerClass($request));
        });
    }

    /**
     * controllerClass：不存在控制器返回 null（不抛异常）
     */
    public function testControllerClassMissing(): void
    {
        $this->withNamespace('app\\api', function () {
            $request = app('request');
            $request->setController('sys.NotExists');

            $this->assertNull(BaseController::controllerClass($request));
        });
    }

    /**
     * controllerName：剥掉 Controller 后缀、保留点分路径、转小写
     */
    public function testControllerName(): void
    {
        $request = app('request');
        $request->setController('sys.SiteController');

        $this->assertSame('sys.site', BaseController::controllerName($request));
    }

    /**
     * controllerName：多级控制器名保留完整点分路径
     */
    public function testControllerNameMultiLevel(): void
    {
        $request = app('request');
        $request->setController('user.index');

        $this->assertSame('user.index', BaseController::controllerName($request));
    }

    /**
     * isExempt：未取到控制器类视作豁免
     */
    public function testIsExemptMissingClassExempts(): void
    {
        $this->withNamespace('app\\api', function () {
            $request = app('request');
            $request->setController('sys.NotExists');
            $request->setAction('lists');

            $this->assertTrue(BaseController::isExempt($request, 'noNeedLogin'));
        });
    }

    /**
     * isExempt：动作命中豁免名单
     */
    public function testIsExemptActionHit(): void
    {
        $this->withNamespace('app\\api', function () {
            $request = app('request');
            $request->setController('sys.Site');
            $request->setAction('config');

            $this->assertTrue(BaseController::isExempt($request, 'noNeedLogin'));
        });
    }

    /**
     * isExempt：动作不在豁免名单
     */
    public function testIsExemptActionMiss(): void
    {
        $this->withNamespace('app\\api', function () {
            $request = app('request');
            $request->setController('sys.Site');
            $request->setAction('detail');

            $this->assertFalse(BaseController::isExempt($request, 'noNeedLogin'));
        });
    }

    /**
     * isExempt：'*' 通配豁免整个控制器
     */
    public function testIsExemptWildcard(): void
    {
        $this->withNamespace('app\\api', function () {
            $request = app('request');
            $request->setController('Index');
            $request->setAction('index');

            $this->assertTrue(BaseController::isExempt($request, 'noNeedLogin'));
        });
    }

    /**
     * isExempt：noNeedAuth 属性不存在时默认属性为空，不豁免
     */
    public function testIsExemptUnknownProperty(): void
    {
        $this->withNamespace('app\\api', function () {
            $request = app('request');
            $request->setController('sys.Site');
            $request->setAction('config');

            $this->assertFalse(BaseController::isExempt($request, 'noSuchProperty'));
        });
    }

    /**
     * isExempt：插件控制器（addon 非空）分支
     */
    public function testIsExemptAddon(): void
    {
        $request = app('request');
        // 指向一个不存在插件，controllerClass 返回 null → 视作豁免
        $request->setController('index');
        $request->setLayer('adminapi');
        $request->addon = 'no_such_addon';

        $this->assertTrue(BaseController::isExempt($request, 'noNeedLogin'));
    }
}
