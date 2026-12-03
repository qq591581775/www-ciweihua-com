<?php

declare(strict_types=1);

namespace app\common\service\sms\engine;

use app\common\service\sms\SmsDriver;
use think\facade\Log;

/**
 * 调试通道.
 *
 * 不连任何服务商，把短信内容写进 runtime 日志并在后台「短信日志」里留痕。
 * 本地开发、演示环境、以及没买短信套餐前先用它把「发码 → 校验 → 重置密码」
 * 整条链路跑通；换成 aliyun / tencent 只是后台改一个下拉。
 */
class Debug extends SmsDriver
{
    /**
     * 发送（仅记录）
     *
     * @param string $mobile
     * @param string $templateId
     * @param array  $params
     */
    public function send(string $mobile, string $templateId, array $params): bool
    {
        $text = implode('，', array_map(
            static fn ($key, $value) => $key . '=' . $value,
            array_keys($params),
            array_values($params)
        ));

        $this->response = '调试通道：' . ($text ?: '（无参数）');
        Log::info('[sms] to=' . $mobile . ' template=' . $templateId . ' params=' . $text);

        return true;
    }
}
