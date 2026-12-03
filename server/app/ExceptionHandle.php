<?php

namespace app;

use app\common\enum\CodeEnum;
use app\common\exception\BusinessException;
use app\common\exception\ResponseException;
use think\db\exception\DataNotFoundException;
use think\db\exception\DuplicateException;
use think\db\exception\ModelNotFoundException;
use think\exception\Handle;
use think\exception\HttpException;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\Response;
use Throwable;

/**
 * 应用异常处理类.
 *
 * 全线只出 JSON：任何异常（含 404/405 这类 HTTP 异常）都统一成
 * `{code, show, msg, data, time}`，不再返回 think 自带的 HTML 错误页。
 * 与业务层（BusinessException / ResponseException / CodeEnum）保持同一口径。
 */
class ExceptionHandle extends Handle
{
    /**
     * 不需要记录信息（日志）的异常类列表.
     *
     * @var array
     */
    protected $ignoreReport = [
        HttpException::class,
        HttpResponseException::class,
        ResponseException::class,
        ModelNotFoundException::class,
        DataNotFoundException::class,
        ValidateException::class,
    ];

    /**
     * 记录异常信息（包括日志或者其它方式记录）.
     */
    public function report(Throwable $exception): void
    {
        // 使用内置的方式记录异常日志
        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param \think\Request $request
     */
    public function render($request, Throwable $e): Response
    {
        // 已经是现成的 Response（控制器/中间件直接 return json()）→ 原样放行
        if ($e instanceof HttpResponseException) {
            return $e->getResponse();
        }

        // 验证器异常 → 参数错误
        if ($e instanceof ValidateException) {
            return $this->build(CodeEnum::PARAM_ERROR->value, $e->getError(), 200, 1);
        }

        // 业务异常 → 按其自带 code / show
        if ($e instanceof BusinessException) {
            return $this->build($e->getCode(), $e->getMessage(), 200, $e->show);
        }

        // 接口结果响应异常 → 带数据返回
        if ($e instanceof ResponseException) {
            return $this->build($e->getCode(), $e->getMessage(), 200, $e->show, $e->data);
        }

        // 记录查不到 → 404
        if ($e instanceof DataNotFoundException || $e instanceof ModelNotFoundException) {
            return $this->build(CodeEnum::NOT_FOUND->value, '数据不存在', 404, 1);
        }

        // 页面型 404：路径不存在且请求方要 HTML（浏览器直接访问）→ 404 状态 + 官网 404 页
        // 接口路径（adminapi / api）始终返回 JSON，见 expectsHtml()
        if ($this->isNotFound($e) && $this->expectsHtml($request)) {
            $page = $this->app->getRootPath() . 'public/web/404.html';
            if (is_file($page)) {
                return response(file_get_contents($page), 404)->contentType('text/html', 'utf-8');
            }
        }

        // HTTP 异常（404 / 405 / 403 …）：保留 HTTP 状态码，body 仍是 JSON
        if ($e instanceof HttpException) {
            $status = $e->getStatusCode();

            return $this->build(
                $this->httpCode($status),
                $this->httpMessage($status),
                $status,
                1,
                $this->debugData($e)
            );
        }

        // 唯一索引撞车（并发抢同一个手机号 / 用户名）：索引是最后一道闸，
        // 这里只给业务提示，不把 SQLSTATE、表名、索引名透出去
        if ($e instanceof DuplicateException) {
            return $this->build(CodeEnum::DATA_EXISTS->value, '该信息已被使用，请更换', 200, 1, $this->debugData($e));
        }

        // 其它未捕获异常 → 500
        $msg = env('APP_DEBUG', false) && $e->getMessage() !== '' ? $e->getMessage() : '服务器繁忙，请稍后重试';

        return $this->build(CodeEnum::ERROR->value, $msg, 500, 1, $this->debugData($e));
    }

    /**
     * 是否为“路径/控制器不存在”类 404 异常.
     */
    private function isNotFound(Throwable $e): bool
    {
        return $e instanceof HttpException && 404 === $e->getStatusCode();
    }

    /**
     * 请求方是否期待 HTML 页面.
     *
     * 接口路径（adminapi / api）始终返回 JSON；其余按 Accept 判断，
     * axios 等客户端默认带 application/json，浏览器直接访问带 text/html。
     */
    private function expectsHtml($request): bool
    {
        $path = ltrim((string) $request->pathinfo(), '/');
        if (preg_match('#^(adminapi|api)(/|$)#i', $path)) {
            return false;
        }

        $accept = strtolower((string) $request->header('accept', ''));
        if ('' === $accept) {
            return true;
        }

        return str_contains($accept, 'text/html') && !str_contains($accept, 'application/json');
    }

    /**
     * HTTP 状态码 → 业务状态码.
     */
    private function httpCode(int $status): int
    {
        return match ($status) {
            404     => CodeEnum::NOT_FOUND->value,
            403     => CodeEnum::FORBIDDEN->value,
            429     => CodeEnum::TOO_MANY_REQUESTS->value,
            default => CodeEnum::ERROR->value,
        };
    }

    /**
     * HTTP 状态码 → 提示语（不透出 think 的内部报错文案）.
     */
    private function httpMessage(int $status): string
    {
        return match ($status) {
            404     => '接口不存在',
            403     => '没有访问权限',
            405     => '请求方式不允许',
            429     => '请求过于频繁，请稍后再试',
            default => '请求失败',
        };
    }

    /**
     * 调试态才附排查信息（异常类 + 原始信息），生产态返回空，避免暴露内部细节.
     */
    private function debugData(Throwable $e): array
    {
        if (!env('APP_DEBUG', false)) {
            return [];
        }

        return [
            'exception' => get_class($e),
            'detail'    => $e->getMessage(),
            'file'      => $e->getFile() . ':' . $e->getLine(),
        ];
    }

    /**
     * 组装接口响应.
     *
     * @param int    $code   业务状态码（见 CodeEnum）
     * @param string $msg    提示语
     * @param int    $status HTTP 状态码
     * @param int    $show   是否前端弹窗提示（1 弹 / 0 静默）
     * @param mixed  $data   附加数据
     */
    private function build(
        int $code,
        string $msg,
        int $status = 200,
        int $show = 1,
        mixed $data = []
    ): \think\response\Json {
        return json([
            'code' => $code,
            'show' => $show,
            'msg'  => $msg,
            'data' => $data,
            'time' => date('Y-m-d H:i:s'),
        ], $status);
    }
}
