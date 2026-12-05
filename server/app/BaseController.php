<?php

declare(strict_types=1);

namespace app;

use app\common\enum\CodeEnum;
use think\App;
use think\exception\ValidateException;
use think\Request;
use think\response\Json;
use think\Validate;

/**
 * 控制器基础类
 */
abstract class BaseController
{
    /**
     * Request实例
     *
     * @var Request
     */
    protected $request;

    /**
     * 应用实例
     *
     * @var App
     */
    protected $app;

    /**
     * 是否批量验证
     *
     * @var bool
     */
    protected $batchValidate = false;

    /**
     * 免登录动作清单
     *
     * 写动作名（小写），'*' 表示整个控制器免登录。中间件在 config/route.php
     * 声明后全局生效，这里按动作精确豁免。
     *
     * @var array
     */
    protected array $noNeedLogin = [];

    /**
     * 免鉴权动作清单
     *
     * 写动作名（小写），'*' 表示整个控制器免鉴权。
     *
     * @var array
     */
    protected array $noNeedAuth = [];

    /**
     * 构造方法
     *
     * @param App $app 应用对象
     */
    public function __construct(App $app)
    {
        $this->app     = $app;
        $this->request = $this->app->request;

        // 控制器初始化
        $this->initialize();
    }

    /**
     * 初始化
     */
    protected function initialize()
    {
    }

    /**
     * 操作成功
     */
    protected function success(mixed $data = [], string $msg = 'success', int $show = 0): Json
    {
        return json([
            'code' => CodeEnum::SUCCESS->value,
            'msg' => $msg,
            'data' => $data,
            'show' => $show,
            'time' => datetime(),
        ]);
    }

    /**
     * 操作失败
     */
    protected function error(string $msg = 'error'): Json
    {
        return json([
            'code' => CodeEnum::ERROR->value,
            'msg' => $msg,
            'data' => [],
            'show' => 1,
            'time' => datetime(),
        ]);
    }

    /**
     * 验证数据
     *
     * @param array        $data     数据
     * @param array|string $validate 验证器名或者验证规则数组
     * @param array        $message  提示信息
     * @param bool         $batch    是否批量验证
     *
     * @throws ValidateException
     *
     * @return array|string|true
     */
    protected function validate(array $data, array|string $validate, array $message = [], bool $batch = false)
    {
        if (is_array($validate)) {
            $v = new Validate();
            $v->rule($validate);
        } else {
            if (strpos($validate, '.')) {
                // 支持场景
                [$validate, $scene] = explode('.', $validate);
            }
            // 多应用下 namespace 被 MultiApp 设为 app\<应用名>（如 app\adminapi），
            // parseClass('validate', ...) 会解析到不存在的 app\adminapi\validate\，
            // 验证器统一在 app\common\validate\，需显式拼接，不能走 parseClass。
            $class = false !== strpos($validate, '\\') ? $validate
                : 'app\\common\\validate\\' . $validate;
            $v     = new $class();
            if (!empty($scene)) {
                $v->scene($scene);
            }
        }

        $v->message($message);

        // 是否批量验证
        if ($batch || $this->batchValidate) {
            $v->batch(true);
        }

        return $v->failException(true)->check($data);
    }

    /**
     * 当前请求指向的控制器完整类名.
     *
     * 核心控制器：多应用下 MultiApp 中间件把首段作为应用名写入
     * request->layer（adminapi / api），request()->controller() 是纯控制器名
     * （如 user），直接交给 App::parseClass('controller', ...) 解析成
     * app\adminapi\controller\UserController（namespace 已被 MultiApp 设为
     * app\adminapi），与框架 Controller::controller() 的解析路径完全一致。
     * 解析失败返回 null（调用方自行决定兜底）。
     */
    public static function controllerClass(Request $request): ?string
    {
        $controller = (string) $request->controller();
        if ('' === $controller) {
            return null;
        }

        // controller() 在完整类名路由（Class@action）下返回带 Controller 后缀
        // 的类名（如 SysController），在默认调度（URL 段）下返回不含后缀的
        // 段名（如 sys）。parseClass 会做 studly 规范化，这里统一补齐后缀：
        // 已带后缀直接解析，否则追加 Controller 后缀。
        $name = str_ends_with($controller, 'Controller') ? $controller : $controller . 'Controller';
        $class = app()->parseClass('controller', $name);

        // class_exists 会触发 autoload：类文件不存在时（如 URL 带已删的模块前缀）
        // autoload include 会抛 ErrorException，而不是返回 false。必须兜住，
        // 否则一个「控制器不存在」的请求会变成 500，而不是 InitMiddleware 的 404。
        try {
            return class_exists($class) ? $class : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * 当前请求的纯控制器名（不含 Controller 后缀、不含层前缀、小写）.
     *
     * 用于权限标识比对：admin_menu.perms 存的是纯「控制器/动作」（如 user/lists），
     * 而 request()->controller() 在完整类名路由下返回带 Controller 后缀的类名
     * （如 SysController），需归一化为纯名（sys）。插件控制器返回规则串（如 index）。
     *
     * @param Request $request 请求对象
     * @return string
     */
    public static function controllerName(Request $request): string
    {
        $controller = (string) $request->controller();
        // 控制器可能是多级（user.index），也可能是单层（index）。
        // 权限标识 perms 存「域.控制器/动作」（如 user.index/lists），
        // 所以这里保留完整点分路径，只剥掉末尾的 Controller 后缀。
        $parts = explode('.', $controller);
        $last  = (string) array_pop($parts);
        $last  = str_ends_with($last, 'Controller') ? substr($last, 0, -10) : $last;
        $parts[] = $last;

        return strtolower(implode('.', $parts));
    }

    /**
     * 当前 action 是否豁免某项检查.
     *
     * @param Request $request  请求对象
     * @param string  $property 控制器豁免属性名（noNeedLogin / noNeedAuth）
     */
    public static function isExempt(Request $request, string $property): bool
    {
        $class = self::controllerClass($request);
        if (null === $class) {
            // 取不到控制器类：视作豁免，避免误拦截
            return true;
        }

        try {
            $ref      = new \ReflectionClass($class);
            $exempted = (array) ($ref->getDefaultProperties()[$property] ?? []);
        } catch (\ReflectionException) {
            return true;
        }

        if (in_array('*', $exempted, true)) {
            return true;
        }

        $action = (string) $request->action();

        return in_array($action, $exempted, true);
    }
}
