<?php

declare(strict_types=1);

namespace app\common\service\sms\engine;

use AlibabaCloud\Dara\Models\RuntimeOptions;
use AlibabaCloud\SDK\Dysmsapi\V20170525\Dysmsapi;
use AlibabaCloud\SDK\Dysmsapi\V20170525\Models\SendSmsRequest;
use AlibabaCloud\SDK\Dysmsapi\V20170525\Models\SendSmsResponse;
use Darabonba\OpenApi\Models\Config;
use app\common\service\sms\SmsDriver;

/**
 * 阿里云短信（dysmsapi SendSms）.
 *
 * 走阿里云官方 SDK（alibabacloud/dysmsapi-20170525）：签名、重试、序列化全交给 SDK，
 * 这里只负责把配置换成 SDK 的 Config，并把 ResponseBody 翻译成通道成功 / 失败。
 * 需要的权限：AliyunDysmsFullAccess（或只授权 SendSms）。
 */
class Aliyun extends SmsDriver
{
    /** @var array<string,mixed> */
    private array $config;

    /** 短信签名（构造器显式传入，或来自 config['sign']） */
    private string $sign;

    /**
     * @param array  $config [access_key_id, access_key_secret, region_id, sign?]
     * @param string $sign   短信签名（兼容旧的 new Aliyun($cfg, $sign) 调用）
     */
    public function __construct(array $config, string $sign = '')
    {
        $this->config = $config;
        $this->sign   = '' !== $sign ? $sign : (string) ($config['sign'] ?? '');
    }

    /**
     * 发送短信
     *
     * @param string $mobile
     * @param string $templateId
     * @param array  $params
     */
    public function send(string $mobile, string $templateId, array $params): bool
    {
        $accessKeyId     = trim((string) ($this->config['access_key_id'] ?? ''));
        $accessKeySecret = trim((string) ($this->config['access_key_secret'] ?? ''));

        if ('' === $accessKeyId || '' === $accessKeySecret) {
            $this->error = '未配置阿里云短信 AccessKey';

            return false;
        }
        if ('' === $this->sign) {
            $this->error = '未配置短信签名';

            return false;
        }
        if ('' === $templateId) {
            $this->error = '未配置该场景的短信模板 ID';

            return false;
        }

        $timeout = max(1, (int) ($this->config['timeout'] ?? 10));

        try {
            $config = new Config([
                'accessKeyId'      => $accessKeyId,
                'accessKeySecret'  => $accessKeySecret,
                'regionId'         => (string) ($this->config['region_id'] ?? 'cn-hangzhou'),
                'connectTimeout'   => $timeout * 1000,
                'readTimeout'      => $timeout * 1000,
                'maxAttempts'      => 0,
            ]);
            $client = new Dysmsapi($config);

            $request = new SendSmsRequest([
                'phoneNumbers'  => $mobile,
                'signName'      => $this->sign,
                'templateCode'  => $templateId,
                'templateParam' => (string) json_encode($params, JSON_UNESCAPED_UNICODE),
            ]);

            $response = $client->sendSmsWithOptions($request, new RuntimeOptions([]));
        } catch (\Throwable $e) {
            $this->response = $this->truncate((string) $e->getMessage());
            $this->error    = '阿里云短信发送失败：' . (string) $e->getMessage();

            return false;
        }

        $body = $response instanceof SendSmsResponse ? $response->body : null;
        $this->response = $this->truncate((string) json_encode(
            ['Code' => $body->code, 'Message' => $body->message, 'RequestId' => $body->requestId, 'BizId' => $body->bizId],
            JSON_UNESCAPED_UNICODE
        ));

        // 成功时 Code=OK；失败时给出 Code + Message，直接透出便于排查模板/签名问题
        if ('OK' !== (string) ($body?->code ?? '')) {
            $this->error = sprintf(
                '阿里云短信发送失败：%s %s',
                (string) ($body?->code ?? '未知错误'),
                (string) ($body?->message ?? '')
            );

            return false;
        }

        return true;
    }
}