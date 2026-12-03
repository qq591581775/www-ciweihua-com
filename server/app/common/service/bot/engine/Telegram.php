<?php

declare(strict_types=1);

namespace app\common\service\bot\engine;

use app\common\service\bot\BotDriver;
use app\common\service\support\HttpClient;

/**
 * Telegram 机器人（Bot API sendMessage）
 */
class Telegram extends BotDriver
{
    /**
     * @param array $config [token, chat_id, endpoint, timeout]
     */
    public function __construct(private array $config)
    {
    }

    public function send(string $type, string $title, string $content): bool
    {
        $token  = trim((string) ($this->config['token'] ?? ''));
        $chatId = trim((string) ($this->config['chat_id'] ?? ''));
        if ('' === $token || '' === $chatId) {
            $this->error = '未配置 Telegram Bot Token / Chat ID';

            return false;
        }

        $endpoint = rtrim((string) ($this->config['endpoint'] ?? 'https://api.telegram.org'), '/');
        $url      = $endpoint . '/bot' . $token . '/sendMessage';
        $text     = '' !== $title ? '<b>' . htmlspecialchars($title, ENT_QUOTES) . '</b>' . "\n" . $content : $content;

        if ('card' === $type) {
            $text = '<b>' . htmlspecialchars($title ?: '通知', ENT_QUOTES) . '</b>' . "\n" . $content;
        }

        $response = HttpClient::postForm($url, [
            'chat_id'    => $chatId,
            'text'       => $text,
            'parse_mode' => 'HTML',
        ], [], max(1, (int) ($this->config['timeout'] ?? HttpClient::DEFAULT_TIMEOUT)));

        $this->response = $this->truncate($response->text());
        if (!$response->isOk()) {
            $this->error = 'Telegram 请求失败：HTTP ' . $response->status;

            return false;
        }

        $body = $response->json();
        if (true !== ($body['ok'] ?? false)) {
            $this->error = (string) ($body['description'] ?? 'Telegram 发送失败');

            return false;
        }

        return true;
    }
}
