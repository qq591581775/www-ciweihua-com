<?php

namespace app\common\exception;

use app\common\enum\CodeEnum;

class BusinessException extends \Exception
{
    /** 是否弹窗提示 */
    public int $show;

    public function __construct(
        string $message = '',
        int $code = CodeEnum::ERROR->value,
        int $show = 1,
        ?\Throwable $previous = null
    ) {
        $this->show = $show;

        parent::__construct($message, $code, $previous);
    }
}
