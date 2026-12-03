<?php

declare(strict_types=1);

namespace app\common\logic\user;

use app\BaseLogic;
use app\common\enum\TerminalEnum;
use app\common\enum\user\UserIdentityStatusEnum;
use app\common\enum\user\UserLogTypeEnum;
use app\common\enum\user\UserSexEnum;
use app\common\model\user\User;
use app\common\model\user\UserIdentity;
use app\common\model\user\UserLog;
use think\facade\Db;

/**
 * 用户统计看板逻辑（后台「用户统计」页）
 *
 * 全部指标现算，本模块没有自己的数据表。
 */
class UserStatLogic extends BaseLogic
{
    /**
     * 趋势图可选天数
     */
    private const TREND_DAYS = [7, 30, 90];

    /**
     * 看板数据
     *
     * @param array $params 请求参数，只取 days（7/30/90，非法值回落 30）
     * @return array
     */
    public function index(array $params = []): array
    {
        $days = (int) ($params['days'] ?? 30);
        if (!in_array($days, self::TREND_DAYS, true)) {
            $days = 30;
        }

        return [
            'overview'       => $this->overview(),
            'register_trend' => $this->registerTrend($days),
            'terminal'       => $this->terminalStat(),
            'sex'            => $this->sexStat(),
        ];
    }

    /**
     * 核心指标
     *
     * @return array
     */
    private function overview(): array
    {
        $today     = date('Y-m-d 00:00:00');
        $weekStart = date('Y-m-d 00:00:00', strtotime('-6 days'));

        return [
            'total_users'    => User::count(),
            'today_new'      => User::where('create_time', '>=', $today)->count(),
            'week_new'       => User::where('create_time', '>=', $weekStart)->count(),
            'today_active'   => $this->todayActiveCount(),
            'identity_users' => UserIdentity::where('status', UserIdentityStatusEnum::VERIFIED->value)->count(),
        ];
    }

    /**
     * 今日活跃用户数（按 user_log 的登录事件去重到用户）
     *
     * @return int
     */
    private function todayActiveCount(): int
    {
        return UserLog::where('type', UserLogTypeEnum::LOGIN->value)
            ->where('create_time', '>=', date('Y-m-d 00:00:00'))
            ->count('DISTINCT user_id');
    }

    /**
     * 注册趋势（按天聚合，缺失的日期补 0，保证折线不断点）
     *
     * @param int $days 统计天数
     * @return array
     */
    private function registerTrend(int $days): array
    {
        $start = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));

        $rows = User::field('DATE(create_time) AS stat_date, COUNT(*) AS num')
            ->where('create_time', '>=', $start)
            ->group('stat_date')
            ->select()
            ->toArray();
        $map  = array_column($rows, 'num', 'stat_date');

        $dates  = [];
        $values = [];
        for ($i = $days - 1; $i >= 0; --$i) {
            $date     = date('Y-m-d', strtotime('-' . $i . ' days'));
            $dates[]  = $date;
            $values[] = (int) ($map[$date] ?? 0);
        }

        return ['dates' => $dates, 'values' => $values];
    }

    /**
     * 注册终端分布
     *
     * @return array
     */
    private function terminalStat(): array
    {
        $rows = User::field('terminal, COUNT(*) AS num')
            ->group('terminal')
            ->select()
            ->toArray();

        $result = [];
        foreach ($rows as $row) {
            $terminal = TerminalEnum::fromValue($row['terminal'] ?? null);
            $result[] = [
                'name'  => $terminal?->label() ?? '其他',
                'value' => (int) $row['num'],
            ];
        }

        return $result;
    }

    /**
     * 实名用户性别分布
     *
     * @return array
     */
    private function sexStat(): array
    {
        $rows = UserIdentity::field('sex, COUNT(*) AS num')
            ->group('sex')
            ->select()
            ->toArray();

        $result = [];
        foreach ($rows as $row) {
            $enum   = UserSexEnum::tryFrom((int) $row['sex']);
            $result[] = [
                'name'  => $enum?->desc() ?? '其他',
                'value' => (int) $row['num'],
            ];
        }

        return $result;
    }
}
