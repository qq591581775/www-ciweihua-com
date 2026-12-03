<?php

declare(strict_types=1);

namespace tests\unit\common\service;

use app\common\service\bot\engine\DingTalk;
use app\common\service\bot\engine\EntWechat;
use app\common\service\bot\engine\Feishu;
use app\common\service\bot\engine\Telegram;
use app\common\service\mail\engine\Mailgun;
use app\common\service\mail\engine\SendCloud;
use app\common\service\sms\engine\Yunpian;
use app\common\service\support\HttpClient;
use app\common\service\support\HttpResponse;
use PHPUnit\Framework\TestCase;

/**
 * 各平台驱动报文与响应处理测试
 */
class ChannelDriverTest extends TestCase
{
    protected function tearDown(): void
    {
        HttpClient::setHandler(null);
        parent::tearDown();
    }

    public function testYunpianSendsTemplateAndParsesSuccess(): void
    {
        HttpClient::setHandler(fn () => HttpResponse::fromArray([
            'status' => 200,
            'body'   => ['code' => 0, 'msg' => 'OK'],
        ]));

        $driver = new Yunpian(['apikey' => 'yp-key', 'sign' => 'Movesay']);
        self::assertTrue($driver->send('13800138000', '123456', ['code' => '8888']));

        $last = HttpClient::last();
        self::assertSame('https://sms.yunpian.com/v2/sms/tpl_single_send.json', $last['url']);
        self::assertStringContainsString('apikey=yp-key', $last['body']);
        self::assertStringContainsString('tpl_id=123456', $last['body']);
        self::assertStringContainsString('%23code%23%3D8888', $last['body']);
        self::assertStringContainsString('sign=Movesay', $last['body']);
    }

    public function testYunpianReportsBusinessError(): void
    {
        HttpClient::setHandler(fn () => HttpResponse::fromArray([
            'status' => 200,
            'body'   => ['code' => 2, 'msg' => '余额不足'],
        ]));

        $driver = new Yunpian(['apikey' => 'yp-key']);
        self::assertFalse($driver->send('13800138000', '123456', ['code' => '8888']));
        self::assertSame('余额不足', $driver->getError());
    }

    public function testSendCloudAndMailgunSendMail(): void
    {
        HttpClient::setHandler(function (string $method, string $url) {
            if (str_contains($url, 'sendcloud')) {
                return HttpResponse::fromArray(['status' => 200, 'body' => ['result' => true, 'message' => 'ok']]);
            }

            return HttpResponse::fromArray(['status' => 200, 'body' => ['id' => '<msg@example.com>']]);
        });

        $sendcloud = new SendCloud(['api_user' => 'sc', 'api_key' => 'key', 'from' => 'robot@example.com']);
        self::assertTrue($sendcloud->send('user@example.com', '标题', '<p>正文</p>'));

        $mailgun = new Mailgun(['domain' => 'mg.example.com', 'api_key' => 'key', 'from' => 'robot@example.com']);
        self::assertTrue($mailgun->send('user@example.com', '标题', '<p>正文</p>'));

        $last = HttpClient::last();
        self::assertSame('https://api.mailgun.net/v3/mg.example.com/messages', $last['url']);
        self::assertStringStartsWith('Basic ', (string) $last['headers']['Authorization']);
        self::assertStringContainsString('subject=%E6%A0%87%E9%A2%98', $last['body']);
    }

    public function testDingTalkTextMarkdownCardAndSignature(): void
    {
        HttpClient::setHandler(fn () => HttpResponse::fromArray([
            'status' => 200,
            'body'   => ['errcode' => 0, 'errmsg' => 'ok'],
        ]));

        $driver = new DingTalk([
            'webhook' => 'https://oapi.dingtalk.com/robot/send?access_token=abc',
            'secret'  => 'SEC123',
        ]);

        self::assertTrue($driver->send('text', '', '纯文本'));
        $text = json_decode(HttpClient::last()['body'], true);
        self::assertSame('text', $text['msgtype']);
        self::assertStringContainsString('timestamp=', HttpClient::last()['url']);
        self::assertStringContainsString('sign=', HttpClient::last()['url']);

        self::assertTrue($driver->send('markdown', '标题', '**加粗**'));
        self::assertSame('markdown', json_decode(HttpClient::last()['body'], true)['msgtype']);

        self::assertTrue($driver->send('card', '标题', '卡片正文'));
        self::assertSame('actionCard', json_decode(HttpClient::last()['body'], true)['msgtype']);
    }

    public function testFeishuTextPostCardAndSignature(): void
    {
        HttpClient::setHandler(fn () => HttpResponse::fromArray([
            'status' => 200,
            'body'   => ['code' => 0, 'msg' => 'success'],
        ]));

        $driver = new Feishu([
            'webhook' => 'https://open.feishu.cn/open-apis/bot/v2/hook/abc',
            'secret'  => 'FS123',
        ]);

        self::assertTrue($driver->send('text', '标题', '纯文本'));
        $payload = json_decode(HttpClient::last()['body'], true);
        self::assertSame('text', $payload['msg_type']);
        self::assertArrayHasKey('timestamp', $payload);
        self::assertArrayHasKey('sign', $payload);

        self::assertTrue($driver->send('markdown', '标题', '正文'));
        self::assertSame('post', json_decode(HttpClient::last()['body'], true)['msg_type']);

        self::assertTrue($driver->send('card', '标题', '正文'));
        self::assertSame('interactive', json_decode(HttpClient::last()['body'], true)['msg_type']);
    }

    public function testEntWechatAndTelegramSend(): void
    {
        HttpClient::setHandler(function (string $method, string $url) {
            if (str_contains($url, 'qyapi.weixin.qq.com')) {
                return HttpResponse::fromArray(['status' => 200, 'body' => ['errcode' => 0]]);
            }

            return HttpResponse::fromArray(['status' => 200, 'body' => ['ok' => true, 'result' => ['message_id' => 1]]]);
        });

        $ent = new EntWechat(['webhook' => 'https://qyapi.weixin.qq.com/cgi-bin/webhook/send?key=abc']);
        self::assertTrue($ent->send('markdown', '标题', '正文'));
        self::assertSame('markdown', json_decode(HttpClient::last()['body'], true)['msgtype']);

        $tg = new Telegram(['token' => '123:abc', 'chat_id' => '100']);
        self::assertTrue($tg->send('text', '标题', '<b>正文</b>'));
        $last = HttpClient::last();
        self::assertSame('https://api.telegram.org/bot123:abc/sendMessage', $last['url']);
        self::assertStringContainsString('chat_id=100', $last['body']);
        self::assertStringContainsString('parse_mode=HTML', $last['body']);
    }
}
