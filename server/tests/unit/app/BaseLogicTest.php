<?php

declare(strict_types=1);

namespace tests\unit\app;

use app\BaseLogic;
use app\common\enum\StatusEnum;
use tests\TestCase;

/**
 * app/BaseLogic.php 测试
 *
 * 覆盖：buildParams 分页排序默认值、buildFrontParams 前台页宽上限、buildWhere 各类条件组装。
 */
class BaseLogicTest extends TestCase
{
    /**
     * 构造可用的匿名逻辑实例
     */
    private function makeLogic(): BaseLogic
    {
        return new class extends BaseLogic {
            /**
             * 暴露受保护方法供测试调用
             */
            public function callBuildParams(array $params): array
            {
                return $this->buildParams($params);
            }

            /**
             * 暴露受保护方法供测试调用
             */
            public function callBuildFrontParams(array $params): array
            {
                return $this->buildFrontParams($params);
            }

            /**
             * 暴露受保护方法供测试调用
             */
            public function callBuildWhere(array $params, array $fields): array
            {
                return $this->buildWhere($params, $fields);
            }
        };
    }

    /**
     * buildParams：默认值
     */
    public function testBuildParamsDefaults(): void
    {
        $this->assertSame([1, 15, 'id', 'desc'], $this->makeLogic()->callBuildParams([]));
    }

    /**
     * buildParams：自定义值与类型转换
     */
    public function testBuildParamsCustom(): void
    {
        $this->assertSame(
            [3, 20, 'create_time', 'asc'],
            $this->makeLogic()->callBuildParams([
                'page_no'    => '3',
                'page_size'  => '20',
                'sort_field' => 'create_time',
                'sort_order' => 'asc',
            ])
        );
    }

    /**
     * buildFrontParams：默认值与页宽上限 50
     */
    public function testBuildFrontParamsDefaults(): void
    {
        $this->assertSame([1, 15], $this->makeLogic()->callBuildFrontParams([]));
    }

    /**
     * buildFrontParams：页宽超过上限截断到 50，page_no 不小于 1
     */
    public function testBuildFrontParamsCap(): void
    {
        $this->assertSame(
            [1, 50],
            $this->makeLogic()->callBuildFrontParams(['page_no' => '0', 'page_size' => '999'])
        );
    }

    /**
     * buildWhere：int/str/like 条件
     */
    public function testBuildWhereBasic(): void
    {
        $where = $this->makeLogic()->callBuildWhere([
            'id'     => '5',
            'name'   => '张三',
            'mobile' => '138',
        ], [
            'id'     => 'int',
            'name'   => 'str',
            'mobile' => 'like',
        ]);

        $this->assertSame([
            ['id', '=', 5],
            ['name', '=', '张三'],
            ['mobile', 'like', '%138%'],
        ], $where);
    }

    /**
     * buildWhere：BackedEnum 值转原生 value
     */
    public function testBuildWhereEnum(): void
    {
        $where = $this->makeLogic()->callBuildWhere([
            'status' => StatusEnum::ENABLED,
        ], [
            'status' => 'int',
        ]);

        $this->assertSame([['status', '=', StatusEnum::ENABLED->value]], $where);
    }

    /**
     * buildWhere：空值跳过
     */
    public function testBuildWhereSkipsEmpty(): void
    {
        $where = $this->makeLogic()->callBuildWhere([
            'id'   => '',
            'name' => null,
        ], [
            'id'   => 'int',
            'name' => 'str',
        ]);

        $this->assertSame([], $where);
    }

    /**
     * buildWhere：时间范围取 _start/_end
     */
    public function testBuildWhereTimeRange(): void
    {
        $where = $this->makeLogic()->callBuildWhere([
            'create_time_start' => '2026-01-01 00:00:00',
            'create_time_end'   => '2026-12-31 23:59:59',
        ], [
            'create_time' => 'time',
        ]);

        $this->assertSame([
            ['create_time', '>=', '2026-01-01 00:00:00'],
            ['create_time', '<=', '2026-12-31 23:59:59'],
        ], $where);
    }

    /**
     * buildWhere：数值区间取 _min/_max
     */
    public function testBuildWhereBetween(): void
    {
        $where = $this->makeLogic()->callBuildWhere([
            'price_min' => '10',
            'price_max' => '99.5',
        ], [
            'price' => 'between',
        ]);

        $this->assertSame([
            ['price', '>=', '10'],
            ['price', '<=', '99.5'],
        ], $where);
    }

    /**
     * buildWhere：字段别名（define 带 : 冒号映射）
     */
    public function testBuildWhereFieldAlias(): void
    {
        $where = $this->makeLogic()->callBuildWhere([
            'uid' => '7',
        ], [
            'uid' => 'int:user_id',
        ]);

        $this->assertSame([['user_id', '=', 7]], $where);
    }
}
