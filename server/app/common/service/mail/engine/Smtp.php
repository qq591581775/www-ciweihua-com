<?php

declare(strict_types=1);

namespace app\common\service\mail\engine;

use app\common\service\mail\MailDriver;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * SMTP 通道（基于 PHPMailer）.
 *
 * 支持三种连法，后台配「加密方式」即可：
 *   ssl   —— 465 端口，连接即 TLS
 *   tls   —— 587 端口，EHLO 之后 STARTTLS 升级
 *   空    —— 25 端口明文（内网 / 本地测试服务器）
 *
 * 认证、MIME 编码、中文主题、附件与超时全部交给 PHPMailer，
 * 本项目只负责把集成中心的配置映射成 PHPMailer 参数。
 */
class Smtp extends MailDriver
{
    /**
     * 超时（秒）
     */
    private int $timeout;

    /**
     * @param array $config [host, port, user, pass, secure, from, from_name, timeout]
     */
    public function __construct(private array $config)
    {
        $this->timeout = max(3, (int) ($config['timeout'] ?? 10));
    }

    /**
     * 发送邮件
     *
     * @param string $to
     * @param string $subject
     * @param string $html
     */
    public function send(string $to, string $subject, string $html): bool
    {
        try {
            $from = trim((string) ($this->config['from'] ?? '')) ?: trim((string) ($this->config['user'] ?? ''));
            if ('' === $from) {
                throw new \RuntimeException('未配置发件人邮箱');
            }

            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = trim((string) ($this->config['host'] ?? ''));
            $secure           = self::normalizeSecure((string) ($this->config['secure'] ?? ''));
            $mail->Port       = (int) ($this->config['port'] ?? 0) ?: ('ssl' === $secure ? 465 : 25);
            $mail->Timeout    = $this->timeout;
            $mail->CharSet    = 'UTF-8';
            $mail->SMTPDebug  = 0;
            $mail->SMTPAuth   = '' !== trim((string) ($this->config['user'] ?? ''));
            $mail->Username   = (string) ($this->config['user'] ?? '');
            $mail->Password   = (string) ($this->config['pass'] ?? '');

            if ('ssl' === $secure) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ('tls' === $secure) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                // 后台选择「不加密」时不要自动升级 STARTTLS
                $mail->SMTPSecure  = '';
                $mail->SMTPAutoTLS = false;
            }

            if ('' === $mail->Host) {
                throw new \RuntimeException('未配置 SMTP 服务器地址');
            }

            $mail->setFrom($from, (string) ($this->config['from_name'] ?? ''));
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = trim(strip_tags($html));

            $mail->send();
            $this->response = '250 Message accepted';

            return true;
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();

            return false;
        }
    }

    /**
     * 加密方式归一：后台用 none 表示不加密（空串会被配置读成默认值 ssl）
     */
    public static function normalizeSecure(string $secure): string
    {
        $secure = strtolower(trim($secure));

        return in_array($secure, ['ssl', 'tls'], true) ? $secure : '';
    }
}
