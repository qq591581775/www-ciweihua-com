<?php

declare(strict_types=1);

namespace app\common\service\bot;

/**
 * 机器人通道驱动基类
 *
 * 统一支持 text / markdown / card 三种消息形态，具体报文由各平台驱动转换。
 */
abstract class BotDriver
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
     * 发送消息
     *
     * @param string $type    text / markdown / card
     * @param string $title   标题
     * @param string $content 内容
     */
    abstract public function send(string $type, string $title, string $content): bool;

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
     * 截断响应，避免日志里塞整段 HTML
     */
    protected function truncate(string $text, int $length = 480): string
    {
        return mb_strlen($text) > $length ? mb_substr($text, 0, $length) . '…' : $text;
    }
}
