<?php

declare(strict_types=1);

namespace app\common\service\mail;

/**
 * 邮件通道驱动基类.
 *
 * 驱动只负责「把这一封信投出去」，成功返回 true；失败把原因写进 error，
 * 由 MailService 统一记日志并抛业务异常。
 */
abstract class MailDriver
{
    /**
     * 通道原始响应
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
     * 发送邮件
     *
     * @param string $to      收件人
     * @param string $subject 主题
     * @param string $html    HTML 正文
     */
    abstract public function send(string $to, string $subject, string $html): bool;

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
     * 截断后写日志
     */
    protected function truncate(string $text, int $length = 480): string
    {
        return mb_strlen($text) > $length ? mb_substr($text, 0, $length) . '…' : $text;
    }
}
