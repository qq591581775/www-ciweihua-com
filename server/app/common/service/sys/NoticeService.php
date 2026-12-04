<?php

declare(strict_types=1);

namespace app\common\service\sys;

use app\common\enum\sys\MailSceneEnum;
use app\common\enum\sys\SmsSceneEnum;
use app\common\model\sys\SysNotice;
use app\common\model\sys\SysNoticeLog;
use app\common\service\bot\BotManager;
use app\common\service\mail\MailService;
use app\common\service\sms\SmsService;
use think\facade\Log;

/**
 * 系统通知分发
 *
 * 按 sys_notice 里配置的场景与发送方式逐条投递，每次投递都落一条 sys_notice_log。
 * 某个渠道没配好（邮件 SMTP、短信模板、机器人 Token）只影响该渠道，不阻断其它渠道。
 */
class NoticeService
{
    /**
     * 发送通知
     *
     * @param string $scene 场景标识（对应 sys_notice.scene）
     * @param array  $vars  模板变量，按 {变量名} 替换
     * @return void
     */
    public static function send(string $scene, array $vars = []): void
    {
        $notice = SysNotice::where('scene', $scene)->where('status', 1)->findOrEmpty();
        if ($notice->isEmpty()) {
            return;
        }

        $channels = array_filter(array_map('trim', explode(',', (string) $notice->channels)));
        if (empty($channels)) {
            return;
        }

        $title   = (string) $notice->name;
        $content = self::render((string) $notice->template, $vars);
        $targets = self::receivers((string) $notice->receivers);

        foreach ($channels as $channel) {
            if ('site' === $channel) {
                self::log($notice, 'site', '', $title, $content, 1, '');

                continue;
            }

            foreach ($targets as $receiver) {
                $ok    = false;
                $error = '';
                try {
                    $ok = self::deliver($channel, $receiver, $title, $content);
                } catch (\Throwable $e) {
                    $error = mb_substr($e->getMessage(), 0, 480);
                    Log::warning('[notice] ' . $scene . '/' . $channel . ' 发送失败：' . $error);
                }
                self::log($notice, $channel, $receiver, $title, $content, $ok ? 1 : 2, $error);
            }
        }
    }

    /**
     * 单渠道投递
     */
    private static function deliver(string $channel, string $receiver, string $title, string $content): bool
    {
        switch ($channel) {
            case 'mail':
                MailService::send($receiver, $title, $content, MailSceneEnum::TEST->value, $content);

                return true;
            case 'sms':
                SmsService::send($receiver, SmsSceneEnum::TEST->value, [], $content);

                return true;
            case 'dingtalk':
                return BotManager::send('dingtalk', $content, 'text', $title);
            default:
                return false;
        }
    }

    /**
     * 记录一次投递
     */
    private static function log(SysNotice $notice, string $channel, string $receiver, string $title, string $content, int $status, string $error): void
    {
        SysNoticeLog::create([
            'notice_id' => (int) $notice->id,
            'scene'     => (string) $notice->scene,
            'channel'   => $channel,
            'receiver'  => $receiver,
            'title'     => mb_substr($title, 0, 250),
            'content'   => $content,
            'status'    => $status,
            'error'     => $error,
        ]);
    }

    /**
     * 模板变量替换
     */
    private static function render(string $template, array $vars): string
    {
        foreach ($vars as $key => $value) {
            $template = str_replace('{' . $key . '}', (string) $value, $template);
        }

        return $template;
    }

    /**
     * 接收人：按渠道自动识别邮箱/手机号，其余按管理员ID解析
     */
    private static function receivers(string $raw): array
    {
        $items = array_filter(array_map('trim', preg_split('/[,，\s]+/', $raw) ?: []));
        $out   = [];
        foreach ($items as $item) {
            if (str_contains($item, '@') || preg_match('/^\d{6,}$/', $item)) {
                $out[] = $item;
            }
        }

        return $out;
    }
}
