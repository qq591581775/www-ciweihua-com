<?php

declare(strict_types=1);

namespace app\common\logic\maint;

use app\BaseLogic;
use app\common\exception\BusinessException;
use app\common\model\maint\MaintCronLog;
use app\common\model\maint\MaintCronTask;
use app\common\service\job\CoreJobs;
use app\common\service\maint\CronScheduler;
use app\common\service\maint\CronExpression;
use app\common\service\support\JobRegistry;
use think\facade\Db;

/**
 * 计划任务逻辑（后台 CRUD / 立即执行 / 执行日志 / 统计）
 */
class MaintCronTaskLogic extends BaseLogic
{
    public function __construct()
    {
        CoreJobs::register();
    }

    /**
     * 计划任务列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params): array
    {
        $where = $this->buildWhere($params, [
            'id'      => 'int',
            'name'    => 'like',
            'handler' => 'str',
            'status'  => 'int',
        ]);
        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = MaintCronTask::where($where)->count();
        $lists = MaintCronTask::where($where)
            ->order($sortField, $sortOrder)
            ->page($pageNo, $pageSize)
            ->select()
            ->each(function (MaintCronTask $item): MaintCronTask {
                $item->append(['status_desc', 'last_status_desc']);
                $item->setAttr('params_arr', $this->decodeParams((string) $item->getAttr('params')));

                return $item;
            })
            ->toArray();

        return ['lists' => $lists, 'count' => $count];
    }

    /**
     * 计划任务详情
     *
     * @param array $params
     * @return array
     */
    public function detail(array $params): array
    {
        $row = MaintCronTask::find((int) ($params['id'] ?? 0));
        if (null === $row) {
            throw new BusinessException('计划任务不存在');
        }
        $row->append(['status_desc', 'last_status_desc']);
        $row->setAttr('params_arr', $this->decodeParams((string) $row->getAttr('params')));

        return $row->toArray();
    }

    /**
     * 新增计划任务
     *
     * @param array $params
     * @return int
     */
    public function add(array $params): int
    {
        $this->assertCron($params);
        $handler = (string) ($params['handler'] ?? '');
        $this->assertHandler($handler);

        $task = MaintCronTask::create([
            'name'        => (string) ($params['name'] ?? ''),
            'handler'     => $handler,
            'params'      => $this->encodeParams($params['params'] ?? ''),
            'cron'        => trim((string) ($params['cron'] ?? '')),
            'status'      => (int) ($params['status'] ?? 1),
            'next_run_at' => CronExpression::next(trim((string) ($params['cron'] ?? ''))) ?? 0,
        ]);

        return (int) $task->getAttr('id');
    }

    /**
     * 编辑计划任务
     *
     * @param array $params
     * @return bool
     */
    public function edit(array $params): bool
    {
        $row = MaintCronTask::find((int) ($params['id'] ?? 0));
        if (null === $row) {
            throw new BusinessException('计划任务不存在');
        }
        $this->assertCron($params);
        $handler = (string) ($params['handler'] ?? '');
        $this->assertHandler($handler);

        $row->setAttr('name', (string) ($params['name'] ?? ''));
        $row->setAttr('handler', $handler);
        $row->setAttr('params', $this->encodeParams($params['params'] ?? ''));
        $row->setAttr('cron', trim((string) ($params['cron'] ?? '')));
        $row->setAttr('status', (int) ($params['status'] ?? $row->getAttr('status')));
        CronScheduler::scheduleNext($row);
        $row->save();

        return true;
    }

    /**
     * 删除计划任务（物理删除）
     *
     * @param array $params
     * @return bool
     */
    public function delete(array $params): bool
    {
        $ids = is_array($params['id']) ? $params['id'] : [$params['id']];
        $ids = array_filter(array_map('intval', $ids));
        if (empty($ids)) {
            throw new BusinessException('参数错误');
        }
        MaintCronTask::destroy($ids);

        return true;
    }

    /**
     * 启停计划任务
     *
     * @param array $params
     * @return bool
     */
    public function update(array $params): bool
    {
        $row = MaintCronTask::find((int) ($params['id'] ?? 0));
        if (null === $row) {
            throw new BusinessException('计划任务不存在');
        }
        $status = 1 === (int) ($params['status'] ?? 0) ? 1 : 0;
        $row->setAttr('status', $status);
        if (1 === $status) {
            CronScheduler::scheduleNext($row);
        }
        $row->save();

        return true;
    }

    /**
     * 立即执行一次（不改变 cron 排期）
     *
     * @param array $params
     * @return array
     */
    public function runNow(array $params): array
    {
        $row = MaintCronTask::find((int) ($params['id'] ?? 0));
        if (null === $row) {
            throw new BusinessException('计划任务不存在');
        }

        return CronScheduler::run($row, false);
    }

    /**
     * 执行日志列表
     *
     * @param array $params
     * @return array
     */
    public function logLists(array $params): array
    {
        $where = $this->buildWhere($params, [
            'task_id' => 'int',
            'status'  => 'int',
        ]);
        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = MaintCronLog::where($where)->count();
        $lists = MaintCronLog::where($where)
            ->order($sortField, $sortOrder)
            ->page($pageNo, $pageSize)
            ->select()
            ->each(function (MaintCronLog $item): MaintCronLog {
                $item->append(['status_desc']);

                return $item;
            })
            ->toArray();

        return ['lists' => $lists, 'count' => $count];
    }

    /**
     * 统计
     *
     * @return array
     */
    public static function stat(): array
    {
        $row = Db::name('maint_cron_task')
            ->field('COUNT(*) AS total, SUM(status = 1) AS enabled, SUM(status = 0) AS disabled, SUM(last_status = 2) AS failed')
            ->select()
            ->first();

        return [
            'total'    => (int) ($row['total'] ?? 0),
            'enabled'  => (int) ($row['enabled'] ?? 0),
            'disabled' => (int) ($row['disabled'] ?? 0),
            'failed'   => (int) ($row['failed'] ?? 0),
        ];
    }

    /**
     * 可用处理器选项
     *
     * @return array<string,string>
     */
    public function options(): array
    {
        return JobRegistry::options('cron');
    }

    /**
     * 校验 Cron 表达式
     *
     * @param array $params
     */
    private function assertCron(array $params): void
    {
        $cron = trim((string) ($params['cron'] ?? ''));
        if (!CronExpression::isValid($cron)) {
            throw new BusinessException('Cron 表达式不合法，需为 5 段（分 时 日 月 周）');
        }
    }

    /**
     * 校验处理器是否已注册
     *
     * @param string $handler
     */
    private function assertHandler(string $handler): void
    {
        if (!JobRegistry::has('cron', $handler)) {
            throw new BusinessException('未知的任务处理器：' . $handler);
        }
    }

    /**
     * 参数入库：数组转 JSON，字符串原样保留并校验 JSON
     *
     * @param mixed $params
     * @return string
     */
    private function encodeParams(mixed $params): string
    {
        if (is_array($params)) {
            return (string) json_encode($params, JSON_UNESCAPED_UNICODE);
        }
        $params = trim((string) $params);
        if ('' === $params) {
            return '{}';
        }
        json_decode($params, true);
        if (JSON_ERROR_NONE !== json_last_error()) {
            throw new BusinessException('任务参数必须是合法 JSON');
        }

        return $params;
    }

    /**
     * 参数出库
     *
     * @param string $params
     * @return array<string,mixed>
     */
    private function decodeParams(string $params): array
    {
        $decoded = json_decode($params, true);

        return is_array($decoded) ? $decoded : [];
    }
}
