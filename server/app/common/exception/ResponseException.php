<?php

namespace app\common\exception;

/**
 * 接口结果响应异常（由 ExceptionHandle 统一转为 JSON 响应）
 */
class ResponseException extends \RuntimeException
{
    /** 是否弹窗提示 */
    public int $show;

    /** 响应数据 */
    public array $data;

    public function __construct(string $message = '', int $code = 0, int $show = 1, array $data = [])
    {
        $this->show = $show;
        $this->data = $data;

        parent::__construct($message, $code);
    }

    /** 重新设置响应数据（用于后置中间件加工） */
    public function setData(array $data): void
    {
        $this->data = $data;
    }
}
