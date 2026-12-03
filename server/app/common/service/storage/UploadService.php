<?php

declare(strict_types=1);

namespace app\common\service\storage;

use app\common\enum\sys\SysFileSourceEnum;
use app\common\logic\sys\SysFileLogic;

/**
 * 前台上传入口（薄封装）.
 *
 * 上传逻辑统一收敛在 SysFileLogic::image/video/file，避免两份重复实现越改越不同步。
 * 保留 image/video/file 三个静态方法的签名与返回结构，UploadController 无需改动。
 *
 * 历史 bug 已在收敛过程中消除：
 *   - use app\common\logic\sys\SysFileLogic 命名空间错误 → app\common\logic\sys\SysFileLogic；
 *   - config('file_image') 等键名错误 → 由 SysFileLogic 使用
 *     config('file.file_image' / 'file_video' / 'file_file')。
 */
class UploadService
{
    /**
     * 上传图片.
     *
     * @param mixed $cid
     *
     * @return array
     *
     * @throws \Exception
     */
    public static function image(
        $cid,
        int $sourceId = 0,
        int $source = SysFileSourceEnum::ADMIN->value,
        string $saveDir = 'uploads/images'
    ) {
        return SysFileLogic::image($cid, $sourceId, $source, $saveDir);
    }

    /**
     * 视频上传.
     *
     * @param mixed $cid
     *
     * @return array
     *
     * @throws \Exception
     */
    public static function video(
        $cid,
        int $sourceId = 0,
        int $source = SysFileSourceEnum::ADMIN->value,
        string $saveDir = 'uploads/video'
    ) {
        return SysFileLogic::video($cid, $sourceId, $source, $saveDir);
    }

    /**
     * 上传文件.
     *
     * @param mixed $cid
     *
     * @return array
     *
     * @throws \Exception
     */
    public static function file(
        $cid,
        int $sourceId = 0,
        int $source = SysFileSourceEnum::ADMIN->value,
        string $saveDir = 'uploads/file'
    ) {
        return SysFileLogic::file($cid, $sourceId, $source, $saveDir);
    }
}
