<?php

declare(strict_types=1);

namespace app\common\service\sms;

/**
 * 短信通道驱动基类.
 *
 * 每个驱动只干一件事：把「手机号 + 模板 + 参数」丢给服务商，成功返回 true。
 * 失败不抛异常，由 SmsService 统一读 getError() 记日志并抛业务异常，
 * 这样「通道报错」与「业务报错」在日志里能分清。
 */
abstract class SmsDriver
{
    /**
     * 通道返回的原始响应（截断后写进日志）
     *
     * @var string
     */
    protected string $response = '';

    /**
     * 失败原因
     *
     * @var string
     */
    protected string $error = '';

    /**
     * 发送短信
     *
     * @param string $mobile     手机号（不含国际区号）
     * @param string $templateId 服务商模板 ID
     * @param array  $params     模板参数，键为服务商要求的参数名
     *
     * @return bool 是否发送成功
     */
    abstract public function send(string $mobile, string $templateId, array $params): bool;

    /**
     * 通道原始响应
     */
    public function getResponse(): string
    {
        return $this->response;
    }

    /**
     * 失败原因
     */
    public function getError(): string
    {
        return $this->error;
    }

    /**
     * 截断响应，避免超长正文写进日志表
     */
    protected function truncate(string $text, int $length = 480): string
    {
        return mb_strlen($text) > $length ? mb_substr($text, 0, $length) . '…' : $text;
    }
}
