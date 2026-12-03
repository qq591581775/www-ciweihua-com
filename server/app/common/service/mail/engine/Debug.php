<?php

declare(strict_types=1);

namespace app\common\service\mail\engine;

use app\common\service\mail\MailDriver;

/**
 * 调试通道.
 *
 * 不连 SMTP，只把邮件正文写进 runtime 日志与「邮件日志」，
 * 本地开发/演示环境用它验证「发码 → 校验」整条链路，
 * 也能在没配邮箱前先把后台流程跑通。切到 smtp 只改后台一个下拉。
 */
class Debug extends MailDriver
{
    /**
     * 发送（仅记录）
     *
     * @param string $to
     * @param string $subject
     * @param string $html
     */
    public function send(string $to, string $subject, string $html): bool
    {
        $this->response = '调试通道：未真实投递';
        \think\facade\Log::info('[mail] to=' . $to . ' subject=' . $subject . ' body=' . strip_tags($html));

        return true;
    }
}
