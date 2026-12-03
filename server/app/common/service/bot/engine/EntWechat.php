<?php

declare(strict_types=1);

namespace app\common\service\bot\engine;

use app\common\service\bot\BotDriver;
use app\common\service\support\HttpClient;

/**
 * 企业微信群机器人
 */
class EntWechat extends BotDriver
{
    /**
     * @param array $config [webhook, timeout]
     */
    public function __construct(private array $config)
    {
    }

    public function send(string $type, string $title, string $content): bool
    {
        $webhook = trim((string) ($this->config['webhook'] ?? ''));
        if ('' === $webhook) {
            $this->error = '未配置企业微信机器人 Webhook';

            return false;
        }

        $payload = match ($type) {
            'markdown' => [
                'msgtype'  => 'markdown',
                'markdown' => ['content' => '' !== $title ? "**{$title}**\n{$content}" : $content],
            ],
            'card' => [
                'msgtype' => 'news',
                'news'    => [
                    'articles' => [[
                        'title'       => $title ?: '通知',
                        'description' => $content,
                        'url'         => (string) ($this->config['url'] ?? ''),
                        'picurl'      => (string) ($this->config['picurl'] ?? ''),
                    ]],
                ],
            ],
            default => [
                'msgtype' => 'text',
                'text'    => ['content' => '' !== $title ? $title . "\n" . $content : $content],
            ],
        };

        $response = HttpClient::postJson($webhook, $payload, [], max(1, (int) ($this->config['timeout'] ?? HttpClient::DEFAULT_TIMEOUT)));
        $this->response = $this->truncate($response->text());

        if (!$response->isOk()) {
            $this->error = '企业微信机器人请求失败：HTTP ' . $response->status;

            return false;
        }

        $body = $response->json();
        if (0 !== (int) ($body['errcode'] ?? -1)) {
            $this->error = (string) ($body['errmsg'] ?? '企业微信机器人发送失败');

            return false;
        }

        return true;
    }
}
