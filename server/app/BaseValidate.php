<?php

declare(strict_types=1);

namespace app;

use think\exception\ValidateException;

/**
 * 基础验证器
 */
abstract class BaseValidate extends \think\Validate
{
    /**
     * 请求方式
     *
     * @var string
     */
    public string $method = 'GET';

    /**
     * 公共默认规则
     *
     * @var array
     */
    protected $baseRule = [
        'page_no'    => 'integer|gt:0',
        'page_size'  => 'integer|between:1,100',
        'sort_order' => 'in:asc,desc',
    ];

    /**
     * 公共默认错误消息
     *
     * @var array
     */
    protected $baseMessage = [
        'page_no.integer'   => '页码必须为整数',
        'page_no.gt'        => '页码必须大于0',
        'page_size.integer' => '每页数量必须为整数',
        'page_size.between' => '每页数量须在1-100之间',
        'sort_order.in'     => '排序方式不正确',
    ];

    /**
     * 构造函数：把公共默认规则合并到子类规则中
     */
    public function __construct()
    {
        parent::__construct();
        $this->rule    = array_merge($this->baseRule, $this->rule);
        $this->message = array_merge($this->baseMessage, $this->message);
    }

    /**
     * 设置请求方式为 GET（列表/详情等读接口用）.
     *
     * @return self
     */
    public function get(): self
    {
        if (!$this->request->isGet()) {
            throw new ValidateException('请求方式错误,请使用get请求方式');
        }
        $this->method = 'GET';

        return $this;
    }

    /**
     * 设置请求方式
     *
     * @return self
     */
    public function post(): self
    {
        if (!$this->request->isPost()) {
            throw new ValidateException('请求方式错误,请使用post请求方式');
        }
        $this->method = 'POST';

        return $this;
    }

    /**
     * 切面验证接收到的参数
     *
     * @param mixed $scene
     * @param array $validateData
     * @return array
     */
    public function goCheck(mixed $scene = null, array $validateData = []): array
    {
        // 接收参数
        if ('GET' == $this->method) {
            $params = request()->get();
        } else {
            $params = request()->post();
            // 兼容前端发送的 JSON body
            if (empty($params) && request()->isJson()) {
                $params = json_decode(request()->getContent(), true) ?: [];
            }
        }
        // 合并验证参数
        $params = array_merge($params, $validateData);

        // 场景
        if ($scene) {
            $result = $this->scene($scene)->check($params);
        } else {
            $result = $this->check($params);
        }

        if (!$result) {
            $exception = \is_array($this->error) ? implode(';', $this->error) : $this->error;

            throw new ValidateException($exception);
        }

        // 3.成功返回数据
        return $params;
    }

    /**
     * 全部字段
     *
     * @return self
     */
    public function all(): self
    {
        return $this->only(array_keys($this->rule));
    }
}
