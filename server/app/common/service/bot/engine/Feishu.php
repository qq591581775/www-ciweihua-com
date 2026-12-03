<?php

declare(strict_types=1);

namespace app\common\service\bot\engine;

use app\common\service\bot\BotDriver;
use app\common\service\support\HttpClient;

/**
 * 飞书群机器人
 *
 * 支持签名校验（secret 非空时把 timestamp + sign 放进报文）。
 */
class Feishu extends BotDriver
{
    /**
     * @param array $config [webhook, secret, timeout]
     */
    public function __construct(private array $config)
    {
    }

    public function send(string $type, string $title, string $content): bool
    {
        $webhook = trim((string) ($this->config['webhook'] ?? ''));
        if ('' === $webhook) {
            $this->error = '未配置飞书机器人 Webhook';

            return false;
        }

        $payload = match ($type) {
            'markdown' => [
                'msg_type' => 'post',
                'content'  => [
                    'post' => [
                        'zh_cn' => [
                            'title'   => $title,
                            'content' => [[['tag' => 'text', 'text' => $content]]],
                        ],
                    ],
                ],
            ],
            'card' => [
                'msg_type' => 'interactive',
                'card'     => [
                    'config'   => ['wide_screen_mode' => true],
                    'header'   => ['title' => ['tag' => 'plain_text', 'content' => $title ?: '通知']],
                    'elements' => [
                        ['tag' => 'div', 'text' => ['tag' => 'lark_md', 'content' => $content]],
                    ],
                ],
            ],
            default => [
                'msg_type' => 'text',
                'content'  => ['text' => '' !== $title ? $title . "\n" . $content : $content],
            ],
        };

        $secret = trim((string) ($this->config['secret'] ?? ''));
        if ('' !== $secret) {
            $timestamp = (string) time();
            $payload['timestamp'] = $timestamp;
            $payload['sign']      = base64_encode(hash_hmac('sha256', $timestamp . "\n" . $secret, $secret, true));
        }

        $response = HttpClient::postJson($webhook, $payload, [], max(1, (int) ($this->config['timeout'] ?? HttpClient::DEFAULT_TIMEOUT)));
        $this->response = $this->truncate($response->text());

        if (!$response->isOk()) {
            $this->error = '飞书机器人请求失败：HTTP ' . $response->status;

            return false;
        }

        $body = $response->json();
        if (0 !== (int) ($body['code'] ?? $body['StatusCode'] ?? -1)) {
            $this->error = (string) ($body['msg'] ?? $body['StatusMessage'] ?? '飞书机器人发送失败');

            return false;
        }

        return true;
    }
}
