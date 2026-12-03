<?php

declare(strict_types=1);

namespace app\common\service\sms\engine;

use app\common\service\sms\SmsDriver;
use app\common\service\support\HttpClient;
use app\common\service\support\HttpResponse;

/**
 * 云片短信（模板单发）.
 *
 * 接口：POST https://sms.yunpian.com/v2/sms/tpl_single_send.json
 * 认证：apikey + tpl_id + tpl_value（#code#=1234&...#）。
 */
class Yunpian extends SmsDriver
{
    private const ENDPOINT = 'https://sms.yunpian.com/v2/sms/tpl_single_send.json';

    /** @var array<string,mixed> */
    private array $config;

    /** 短信签名 */
    private string $sign;

    /**
     * @param array  $config [apikey, sign?]
     * @param string $sign   短信签名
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
        $apikey = trim((string) ($this->config['apikey'] ?? ''));
        if ('' === $apikey) {
            $this->error = '未配置云片短信 apikey';

            return false;
        }
        if ('' === $templateId) {
            $this->error = '未配置该场景的短信模板 ID';

            return false;
        }

        $tplValue = implode('&', array_map(
            static fn ($key, $value) => '#' . ltrim((string) $key, '#') . '#=' . rawurlencode((string) $value),
            array_keys($params),
            array_values($params)
        ));

        $form = [
            'apikey'    => $apikey,
            'mobile'    => $mobile,
            'tpl_id'    => $templateId,
            'tpl_value' => $tplValue,
        ];
        if ('' !== $this->sign) {
            $form['sign'] = $this->sign;
        }

        $timeout  = max(1, (int) ($this->config['timeout'] ?? HttpClient::DEFAULT_TIMEOUT));
        $response = HttpClient::postForm(self::ENDPOINT, $form, [], $timeout);
        $this->response = mb_substr($response->text(), 0, 480);

        if (!$response->isOk()) {
            $this->error = '云片短信请求失败：HTTP ' . $response->status;

            return false;
        }

        $body = $response->json();
        $code = (int) ($body['code'] ?? -1);
        if (0 !== $code) {
            $this->error = (string) ($body['msg'] ?? $body['message'] ?? '云片短信发送失败');

            return false;
        }

        return true;
    }
}
