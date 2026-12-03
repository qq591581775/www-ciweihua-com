<?php

declare(strict_types=1);

namespace app\common\service\mail\engine;

use app\common\service\mail\MailDriver;
use app\common\service\support\HttpClient;

/**
 * SendCloud 邮件通道（apiv2/mail/send）.
 *
 * 用 API 账号而非 SMTP，适合云主机没有 25/465 出网权限的环境。
 */
class SendCloud extends MailDriver
{
    private const ENDPOINT = 'https://api.sendcloud.net/apiv2/mail/send';

    /**
     * @param array $config [api_user, api_key, from, from_name, timeout]
     */
    public function __construct(private array $config)
    {
    }

    public function send(string $to, string $subject, string $html): bool
    {
        $apiUser = trim((string) ($this->config['api_user'] ?? ''));
        $apiKey  = trim((string) ($this->config['api_key'] ?? ''));
        $from    = trim((string) ($this->config['from'] ?? ''));

        if ('' === $apiUser || '' === $apiKey || '' === $from) {
            $this->error = '未配置 SendCloud api_user / api_key / 发件人';

            return false;
        }

        $response = HttpClient::postForm(self::ENDPOINT, [
            'apiUser'  => $apiUser,
            'apiKey'   => $apiKey,
            'from'     => $from,
            'fromName' => (string) ($this->config['from_name'] ?? ''),
            'to'       => $to,
            'subject'  => $subject,
            'html'     => $html,
        ], [], max(1, (int) ($this->config['timeout'] ?? HttpClient::DEFAULT_TIMEOUT)));

        $this->response = $this->truncate($response->text());
        if (!$response->isOk()) {
            $this->error = 'SendCloud 请求失败：HTTP ' . $response->status;

            return false;
        }

        $body = $response->json();
        if (true !== ($body['result'] ?? false)) {
            $this->error = (string) ($body['message'] ?? 'SendCloud 发送失败');

            return false;
        }

        return true;
    }
}
