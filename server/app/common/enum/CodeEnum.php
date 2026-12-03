<?php

declare(strict_types=1);

namespace app\common\enum;

/**
 * 业务状态码枚举.
 *
 * 定义系统中所有业务状态码及其对应的中文描述。
 * 状态码按模块分段，便于扩展和维护：
 * - -1：登录相关
 * - 0：通用成功
 * - 1-999：通用错误
 * - 10000-10099：认证与权限
 * - 10007-10019：文件上传
 * - 10020-10099：数据操作
 * - 10100-10199：用户模块
 * - 10200-10299：订单模块
 * - 10300-10399：支付模块
 * - 10400-10499：商品/库存模块
 *
 *
 * //
 * - 获取状态码数值
 * - $code = CodeEnum::SUCCESS->value;
 * - 0
 *
 * //
 * - 获取状态码描述
 * - $msg = CodeEnum::USER_NOT_EXIST->desc();
 * - '用户不存在'
 *
 * - 从数据库/请求值还原枚举
 * - $enum = CodeEnum::tryFrom(10101);
 * - CodeEnum::USER_NOT_EXIST
 *
 * //
 * - 获取所有选项（用于下拉框或API列表）
 * - $options = CodeEnum::options();
 * - [ -1 => '登录态失效', 0 => '成功', 1 => '请求失败', 2 => '跳转新页面', 10001 => '参数错误', ...]
 */
enum CodeEnum: int
{
    use EnumTrait;

    // ===== 通用状态码 =====
    /** 登录态失效，需重新登录 */
    case LOGIN_FAILURE = -1;

    /** 请求成功 */
    case SUCCESS = 0;

    /** 请求失败（通用错误） */
    case ERROR = 1;

    /** 需跳转新页面（如导出下载） */
    case OPEN_NEW_PAGE = 2;

    /** 请求参数错误（格式、类型、缺失等） */
    case PARAM_ERROR = 10001;

    /** 请求的数据不存在（查询结果为空） */
    case NOT_FOUND = 10002;

    // ===== 认证与权限 (10004-10099) =====
    /** 当前用户无操作权限 */
    case FORBIDDEN = 10004;

    /** 访问令牌无效或已过期 */
    case TOKEN_INVALID = 10005;

    /** 请求频率超出限制，触发流控 */
    case TOO_MANY_REQUESTS = 10006;

    // ===== 文件上传 (10007-10019) =====
    /** 文件上传到服务器失败（IO、权限等） */
    case FILE_UPLOAD_ERROR = 10007;

    /** 文件类型不在允许列表中 */
    case FILE_FORMAT_UNSUPPORTED = 10008;

    /** 文件大小超出系统限制 */
    case FILE_TOO_LARGE = 10009;

    /** 文件不存在或已损坏 */
    case FILE_NOT_FOUND = 10010;

    // ===== 数据操作 (10020-10099) =====
    /** 新增/更新时数据已存在（唯一约束冲突） */
    case DATA_EXISTS = 10020;

    /** 数据已被标记删除或不可用 */
    case DATA_DELETED = 10021;

    /** 数据状态不允许当前操作（如已审核的订单不能再次编辑） */
    case DATA_STATUS_ERROR = 10022;

    /** 操作失败（通用，多用于数据库写入异常） */
    case OPERATION_FAILED = 10023;

    // ===== 用户模块 (10100-10199) =====
    /** 用户账号不存在 */
    case USER_NOT_EXIST = 10101;

    /** 用户密码错误 */
    case USER_PASSWORD_ERROR = 10102;

    /** 用户账号被锁定，暂时无法登录 */
    case USER_LOCKED = 10103;

    /** 注册时用户名/手机号/邮箱已被占用 */
    case USER_EXISTS = 10104;

    // ===== 订单模块 (10200-10299) =====
    /** 订单编号不存在 */
    case ORDER_NOT_EXIST = 10201;

    /** 订单当前状态无法执行该操作（如已取消的订单不能支付） */
    case ORDER_STATUS_ERROR = 10202;

    /** 商品库存不足，无法下单 */
    case STOCK_INSUFFICIENT = 10203;

    // ===== 支付模块 (10300-10399) =====
    /** 支付流程失败（渠道返回错误、签名失败等） */
    case PAYMENT_FAILED = 10301;

    /** 支付请求超时，未能获得最终结果 */
    case PAYMENT_TIMEOUT = 10302;

    /** 支付金额校验不通过（与订单不一致等） */
    case PAYMENT_AMOUNT_ERROR = 10303;

    // ===== 商品/库存模块 (10400-10499) =====
    /** 商品信息不存在 */
    case PRODUCT_NOT_EXIST = 10401;

    /** 商品已下架，不可购买 */
    case PRODUCT_OFF_SHELF = 10402;

    /** 库存扣减/增加操作失败（并发冲突、数据异常等） */
    case STOCK_OPERATION_ERROR = 10403;

    /**
     * 获取状态码对应的中文描述.
     *
     * 该方法用于业务层返回错误提示或状态标签。
     *
     * @return string 中文描述文本
     */
    public function desc(): string
    {
        return match ($this) {
            // 通用
            self::SUCCESS                 => '成功',
            self::LOGIN_FAILURE           => '登录态失效',
            self::ERROR                   => '请求失败',
            self::OPEN_NEW_PAGE           => '跳转新页面',
            self::PARAM_ERROR             => '参数错误',
            self::NOT_FOUND               => '数据不存在',

            // 认证与权限
            self::FORBIDDEN               => '权限不足',
            self::TOKEN_INVALID           => 'Token 无效或已过期',
            self::TOO_MANY_REQUESTS       => '请求过于频繁，请稍后再试',

            // 文件上传
            self::FILE_UPLOAD_ERROR       => '文件上传失败',
            self::FILE_FORMAT_UNSUPPORTED => '文件格式不支持',
            self::FILE_TOO_LARGE          => '文件大小超出限制',
            self::FILE_NOT_FOUND          => '文件不存在或已损坏',

            // 数据操作
            self::DATA_EXISTS             => '数据已存在',
            self::DATA_DELETED            => '数据已删除',
            self::DATA_STATUS_ERROR       => '数据状态异常',
            self::OPERATION_FAILED        => '操作失败，请重试',

            // 用户
            self::USER_NOT_EXIST          => '用户不存在',
            self::USER_PASSWORD_ERROR     => '密码错误',
            self::USER_LOCKED             => '账号已锁定',
            self::USER_EXISTS             => '用户已存在',

            // 订单
            self::ORDER_NOT_EXIST         => '订单不存在',
            self::ORDER_STATUS_ERROR      => '订单状态异常',
            self::STOCK_INSUFFICIENT      => '库存不足',

            // 支付
            self::PAYMENT_FAILED          => '支付失败',
            self::PAYMENT_TIMEOUT         => '支付超时',
            self::PAYMENT_AMOUNT_ERROR    => '支付金额异常',

            // 商品/库存
            self::PRODUCT_NOT_EXIST       => '商品不存在',
            self::PRODUCT_OFF_SHELF       => '商品已下架',
            self::STOCK_OPERATION_ERROR   => '库存操作失败',
        };
    }
}
