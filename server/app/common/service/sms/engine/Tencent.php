<?php

declare(strict_types=1);

namespace app\common\service\sms\engine;

use TencentCloud\Common\Credential;
use TencentCloud\Common\Profile\ClientProfile;
use TencentCloud\Common\Profile\HttpProfile;
use TencentCloud\Sms\V20190711\Models\SendSmsRequest;
use TencentCloud\Sms\V20190711\SmsClient;
use app\common\service\sms\SmsDriver;

/**
 * 腾讯云短信（sms SendSms 2019-07-11）.
 *
 * 走腾讯云官方 SDK（tencentcloud/sms）：TC3 签名、序列化、重试全交给 SDK，
 * 这里只负责把配置换成 SDK 的 Credential / Profile，并读 SendStatusSet 判定成败。
 * 需要的密钥权限：QcloudSMSFullAccess。
 */
class Tencent extends SmsDriver
{
    /** @var array<string,mixed> */
    private array $config;

    /** 短信签名 */
    private string $sign;

    /**
     * @param array  $config [secret_id, secret_key, sdk_app_id, region, sign?]
     * @param string $sign   短信签名（兼容旧的 new Tencent($cfg, $sign) 调用）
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
        $secretId = trim((string) ($this->config['secret_id'] ?? ''));
        $secretKey = trim((string) ($this->config['secret_key'] ?? ''));
        $sdkAppId  = trim((string) ($this->config['sdk_app_id'] ?? ''));

        if ('' === $secretId || '' === $secretKey) {
            $this->error = '未配置腾讯云短信 SecretId / SecretKey';

            return false;
        }
        if ('' === $sdkAppId) {
            $this->error = '未配置腾讯云短信 SdkAppId';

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
            $credential = new Credential($secretId, $secretKey);

            $httpProfile = new HttpProfile();
            $httpProfile->setReqMethod('POST');
            $httpProfile->setReqTimeout($timeout);

            $profile = new ClientProfile();
            $profile->setSignMethod(ClientProfile::SIGN_TC3_SHA256);
            $profile->setHttpProfile($httpProfile);

            $client = new SmsClient(
                $credential,
                (string) ($this->config['region'] ?? 'ap-guangzhou'),
                $profile
            );

            $request = new SendSmsRequest();
            $request->PhoneNumberSet   = ['+86' . $mobile];
            $request->SmsSdkAppid      = $sdkAppId;
            $request->Sign            = $this->sign;
            $request->TemplateID       = $templateId;
            // 腾讯云按顺序取数组，不认键名
            $request->TemplateParamSet = array_values(array_map('strval', $params));

            $response = $client->SendSms($request);
        } catch (\Throwable $e) {
            $this->response = $this->truncate((string) $e->getMessage());
            $this->error    = '腾讯云短信发送失败：' . (string) $e->getMessage();

            return false;
        }

        // 顶层错误（鉴权、参数）由 SDK 抛异常，能走到这里说明 SendStatusSet 是有效返回
        $this->response = $this->truncate((string) $response->toJsonString());

        $statuses = $response->SendStatusSet ?? [];
        foreach ($statuses as $item) {
            if ('Ok' !== (string) ($item->Code ?? '')) {
                $this->error = sprintf(
                    '腾讯云短信发送失败：%s %s',
                    (string) ($item->Code ?? '未知错误'),
                    (string) ($item->Message ?? '')
                );

                return false;
            }
        }

        if ([] === $statuses) {
            $this->error = '腾讯云短信未返回发送结果';

            return false;
        }

        return true;
    }
}