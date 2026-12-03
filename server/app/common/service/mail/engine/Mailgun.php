<?php

declare(strict_types=1);

namespace app\common\service\mail\engine;

use app\common\service\mail\MailDriver;
use app\common\service\support\HttpClient;

/**
 * Mailgun 邮件通道（v3 messages）.
 *
 * 认证：HTTP Basic（用户名 api，密码为 API Key）。
 */
class Mailgun extends MailDriver
{
    /**
     * @param array $config [domain, api_key, from, endpoint, timeout]
     */
    public function __construct(private array $config)
    {
    }

    public function send(string $to, string $subject, string $html): bool
    {
        $domain = trim((string) ($this->config['domain'] ?? ''));
        $apiKey = trim((string) ($this->config['api_key'] ?? ''));
        $from   = trim((string) ($this->config['from'] ?? ''));

        if ('' === $domain || '' === $apiKey || '' === $from) {
            $this->error = '未配置 Mailgun 域名 / API Key / 发件人';

            return false;
        }

        $endpoint = rtrim((string) ($this->config['endpoint'] ?? 'https://api.mailgun.net'), '/');
        $url      = $endpoint . '/v3/' . $domain . '/messages';

        $response = HttpClient::postForm($url, [
            'from'    => $from,
            'to'      => $to,
            'subject' => $subject,
            'html'    => $html,
        ], [
            'Authorization' => 'Basic ' . base64_encode('api:' . $apiKey),
        ], max(1, (int) ($this->config['timeout'] ?? HttpClient::DEFAULT_TIMEOUT)));

        $this->response = $this->truncate($response->text());
        if (!$response->isOk()) {
            $this->error = 'Mailgun 请求失败：HTTP ' . $response->status;

            return false;
        }

        $body = $response->json();
        if ('' === (string) ($body['id'] ?? '')) {
            $this->error = (string) ($body['message'] ?? 'Mailgun 发送失败');

            return false;
        }

        return true;
    }
}
