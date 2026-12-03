<?php

declare(strict_types=1);

namespace app;

/**
 * 基础逻辑类
 */
abstract class BaseLogic
{
    // 前台列表页宽上限：page_size 由调用方传，不设上限等于把「一次拖走整张表」做成接口
    protected const FRONT_MAX_PAGE_SIZE = 50;

    /**
     * 生成分页与排序参数
     *
     * @param array $params
     * @return array
     */
    protected function buildParams(array $params): array
    {
        return [
            (int) ($params['page_no'] ?? 1),
            (int) ($params['page_size'] ?? 15),
            $params['sort_field'] ?? 'id',
            $params['sort_order'] ?? 'desc',
        ];
    }

    /**
     * 生成前台分页参数（只分页：排序列与页宽都不由调用方说了算）
     *
     * @param array $params
     * @return array
     */
    protected function buildFrontParams(array $params): array
    {
        return [
            max(1, (int) ($params['page_no'] ?? 1)),
            max(1, min(self::FRONT_MAX_PAGE_SIZE, (int) ($params['page_size'] ?? 15))),
        ];
    }

    /**
     * 生成列表查询条件（int 整型等值、str 字符串等值、like 模糊、time 时间范围、between 数值区间）
     *
     * @param array $params
     * @param array $fields
     * @return array
     */
    protected function buildWhere(array $params, array $fields): array
    {
        $where = [];
        foreach ($fields as $key => $define) {
            [$type, $field] = array_pad(explode(':', (string) $define, 2), 2, '');
            $field          = '' === $field ? $key : $field;

            // 时间范围取 _start/_end，数值区间取 _min/_max
            if ('time' === $type || 'between' === $type) {
                [$from, $to] = 'time' === $type ? ['_start', '_end'] : ['_min', '_max'];
                $start       = $params[$key . $from] ?? '';
                $end         = $params[$key . $to]   ?? '';
                if ('' !== (string) $start) {
                    $where[] = [$field, '>=', $start];
                }
                if ('' !== (string) $end) {
                    $where[] = [$field, '<=', $end];
                }

                continue;
            }

            $value = $params[$key] ?? '';
            if ($value instanceof \BackedEnum) {
                $value = $value->value;
            }
            if ('' === (string) $value) {
                continue;
            }
            $where[] = match ($type) {
                'int'   => [$field, '=', (int) $value],
                'like'  => [$field, 'like', '%' . $value . '%'],
                default => [$field, '=', $value],
            };
        }

        return $where;
    }
}
