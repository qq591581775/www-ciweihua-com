<?php

declare(strict_types=1);

namespace app\common\service\bot\engine;

use app\common\service\bot\BotDriver;
use app\common\service\support\HttpClient;

/**
 * 钉钉群机器人
 *
 * webhook 支持加签：secret 非空时按 timestamp + "\n" + secret 计算 HmacSHA256。
 */
class DingTalk extends BotDriver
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
            $this->error = '未配置钉钉机器人 Webhook';

            return false;
        }

        $payload = match ($type) {
            'markdown' => [
                'msgtype'  => 'markdown',
                'markdown' => ['title' => $title, 'text' => $content],
            ],
            'card' => [
                'msgtype'    => 'actionCard',
                'actionCard' => [
                    'title' => $title,
                    'text'  => $content,
                    'btnOrientation' => '0',
                ],
            ],
            default => [
                'msgtype' => 'text',
                'text'    => ['content' => '' !== $title ? $title . "\n" . $content : $content],
            ],
        };

        $url = $this->signedUrl($webhook);
        $response = HttpClient::postJson($url, $payload, [], max(1, (int) ($this->config['timeout'] ?? HttpClient::DEFAULT_TIMEOUT)));
        $this->response = $this->truncate($response->text());

        if (!$response->isOk()) {
            $this->error = '钉钉机器人请求失败：HTTP ' . $response->status;

            return false;
        }

        $body = $response->json();
        if (0 !== (int) ($body['errcode'] ?? -1)) {
            $this->error = (string) ($body['errmsg'] ?? '钉钉机器人发送失败');

            return false;
        }

        return true;
    }

    /**
     * 加签后的 webhook 地址
     */
    private function signedUrl(string $webhook): string
    {
        $secret = trim((string) ($this->config['secret'] ?? ''));
        if ('' === $secret) {
            return $webhook;
        }

        $timestamp = (string) (int) round(microtime(true) * 1000);
        $sign      = base64_encode(hash_hmac('sha256', $timestamp . "\n" . $secret, $secret, true));
        $query     = http_build_query(['timestamp' => $timestamp, 'sign' => $sign], '', '&', PHP_QUERY_RFC3986);

        return $webhook . (str_contains($webhook, '?') ? '&' : '?') . $query;
    }
}
