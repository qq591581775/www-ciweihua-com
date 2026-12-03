<?php

namespace app\common\logic\sys;

use app\BaseLogic;
use app\common\enum\sys\SysFileSourceEnum;
use app\common\enum\sys\SysFileTypeEnum;
use app\common\model\sys\SysFile;
use app\common\service\storage\Driver as StorageDriver;
use think\facade\Cache;

/**
 * 文件逻辑
 */
class SysFileLogic extends BaseLogic
{
    /**
     * 文件列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params = []): array
    {
        $where = $this->buildWhere($params, [
            'type' => 'str',
            'source' => 'str',
            'name' => 'like',
        ]);
        // 分类筛选
        if (!empty($params['cid'])) {
            $cateChild = SysFileCateLogic::childIds((int) $params['cid']);
            array_push($cateChild, $params['cid']);
            $where[] = ['cid', 'in', $cateChild];
        }

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = (new SysFile())->where($where)->count();
        $lists = (new SysFile())->field(['id,cid,type,name,uri,create_time'])
            ->where($where)
            ->order($sortField, $sortOrder)
            ->page($pageNo, $pageSize)
            ->select()
            ->toArray()
        ;

        foreach ($lists as &$item) {
            $item['url'] = self::getFileUrl($item['uri']);
        }

        return [
            'lists'     => $lists,
            'count'     => $count,
        ];
    }

    /**
     * 移动文件
     *
     * @param mixed $params
     */
    public static function move($params)
    {
        (new SysFile())->whereIn('id', $params['ids'])
            ->update([
                'cid' => $params['cid'],
            ])
        ;
    }

    /**
     * 重命名文件
     *
     * @param mixed $params
     */
    public static function rename($params)
    {
        (new SysFile())->where('id', $params['id'])
            ->update([
                'name' => $params['name'],
            ])
        ;
    }

    /**
     * 删除文件（支持一次传多个 id）
     *
     * @param array $params
     */
    public static function delete(array $params)
    {
        $result        = SysFile::whereIn('id', $params['ids'])->select();
        $StorageDriver = new StorageDriver([
            'default' => config('storage.default', 'local'),
            'engine'  => config('storage') ?? ['local' => []],
        ]);
        foreach ($result as $item) {
            $StorageDriver->delete($item['uri']);
        }
        SysFile::destroy($params['ids']);
    }

    /**
     * 补全文件地址（原 SysFileService::getFileUrl）.
     *
     * @remark
     * 场景一:补全域名路径,仅传参$uri;
     *      例: SysFileLogic::getFileUrl('uploads/img.png');
     *
     * 场景二:补全获取web根目录路径, 传参$uri 和 $type = public_path;
     *      例: SysFileLogic::getFileUrl('uploads/img.png', 'public_path');
     *
     * 场景三:获取当前储存方式的域名
     *      例: SysFileLogic::getFileUrl();
     *
     * $uri 允许为 null：配置项未设置时 SysConfigService::get() 会返回 null，
     * 此时按空串处理，返回「域名 + /」，由调用方决定是否回退到默认图。
     *
     * @param string|null $uri
     * @param string      $type
     * @return string
     */
    public static function getFileUrl(?string $uri = null, string $type = ''): string
    {
        $uri = (string) $uri;

        if (strstr($uri, 'http://')) {
            return $uri;
        }
        if (strstr($uri, 'https://')) {
            return $uri;
        }

        $default = Cache::get('STORAGE_DEFAULT');
        if (!$default) {
            $default = config('storage.default', 'local');
            Cache::set('STORAGE_DEFAULT', $default);
        }

        if ('local' === $default) {
            if ('public_path' == $type) {
                return public_path() . $uri;
            }
            $domain = request()->domain();
        } else {
            $storage = Cache::get('STORAGE_ENGINE');
            if (!$storage) {
                $storage = config('storage.' . $default);
                Cache::set('STORAGE_ENGINE', $storage);
            }
            $domain = $storage ? $storage['domain'] : '';
        }

        return self::format($domain, $uri);
    }

    /**
     * 转相对路径（原 SysFileService::setFileUrl）.
     *
     * @param mixed $uri
     * @return mixed
     */
    public static function setFileUrl($uri)
    {
        $default = config('storage.default', 'local');
        if ('local' === $default) {
            $domain = request()->domain();

            return str_replace($domain . '/', '', $uri);
        }
        $storage = config('storage.' . $default);

        return str_replace($storage['domain'] . '/', '', $uri);
    }

    /**
     * 递归转相对路径（原 SysFileService::setFileUrlDeep）.
     *
     * 整包存 JSON 的配置里，图片地址散在任意深度，逐个字段判不现实；
     * 入库时统一去域名，换域名或换储存方式才不会留下一批旧地址。
     * 只处理字符串，非图片的文案本来不含当前域名，str_replace 命中不了也就原样保留。
     *
     * @param mixed $node
     * @return mixed
     */
    public static function setFileUrlDeep(mixed $node): mixed
    {
        if (is_array($node)) {
            foreach ($node as $key => $item) {
                $node[$key] = self::setFileUrlDeep($item);
            }

            return $node;
        }

        return is_string($node) ? self::setFileUrl($node) : $node;
    }

    /**
     * 格式化url（原 SysFileService::format）.
     *
     * @param mixed $domain
     * @param mixed $uri
     * @return string
     */
    public static function format($domain, $uri)
    {
        // 处理域名
        $domainLen   = strlen($domain);
        $domainRight = substr($domain, $domainLen - 1, 1);
        if ('/' == $domainRight) {
            $domain = substr_replace($domain, '', $domainLen - 1, 1);
        }

        // 处理uri
        $uriLeft = substr($uri, 0, 1);
        if ('/' == $uriLeft) {
            $uri = substr_replace($uri, '', 0, 1);
        }

        return trim($domain) . '/' . trim($uri);
    }

    /**
     * 上传图片（原 UploadService::image）.
     *
     * @param mixed  $cid      分类 ID
     * @param int    $sourceId 来源 ID
     * @param int    $source   来源
     * @param string $saveDir  保存目录
     * @return array
     */
    public static function image($cid, int $sourceId = 0, int $source = SysFileSourceEnum::ADMIN->value, string $saveDir = 'uploads/images')
    {
        try {
            $config = [
                'default' => config('storage.default', 'local'),
                'engine'  => config('storage') ?? ['local' => []],
            ];

            // 执行文件上传
            $StorageDriver = new StorageDriver($config);
            $StorageDriver->setUploadFile('file');
            $fileName = $StorageDriver->getFileName();
            $fileInfo = $StorageDriver->getFileInfo();

            // 校验上传文件后缀
            if (!in_array(strtolower($fileInfo['ext']), config('file.file_image'))) {
                throw new \Exception('上传图片不允许上传' . $fileInfo['ext'] . '文件');
            }

            // 校验上传图片大小限制（单位 MB，0 表示不限制）
            $imageSizeLimit = (int) config('file.file_image_size', 0);
            if ($imageSizeLimit > 0 && $fileInfo['size'] > $imageSizeLimit * 1024 * 1024) {
                throw new \Exception('上传图片大小不能超过' . $imageSizeLimit . 'MB');
            }

            // 上传文件
            $saveDir = self::getUploadUrl($saveDir);
            if (!$StorageDriver->upload($saveDir)) {
                throw new \Exception($StorageDriver->getError());
            }

            // 处理文件名称
            if (strlen($fileInfo['name']) > 128) {
                $name             = substr($fileInfo['name'], 0, 123);
                $nameEnd          = substr($fileInfo['name'], strlen($fileInfo['name']) - 5, strlen($fileInfo['name']));
                $fileInfo['name'] = $name . $nameEnd;
            }

            // 写入数据库中
            $file = SysFile::create([
                'cid'         => $cid,
                'type'        => SysFileTypeEnum::IMAGE->value,
                'name'        => $fileInfo['name'],
                'uri'         => $saveDir . '/' . str_replace('\\', '/', $fileName),
                'source'      => $source,
                'source_id'   => $sourceId,
            ]);

            // 返回结果
            return [
                'id'   => $file['id'],
                'cid'  => $file['cid'],
                'type' => $file['type'],
                'name' => $file['name'],
                'uri'  => self::getFileUrl($file['uri']),
                'url'  => $file['uri'],
            ];
        } catch (\Exception $e) {
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * 上传视频（原 UploadService::video）.
     *
     * @param mixed  $cid      分类 ID
     * @param int    $sourceId 来源 ID
     * @param int    $source   来源
     * @param string $saveDir  保存目录
     * @return array
     */
    public static function video($cid, int $sourceId = 0, int $source = SysFileSourceEnum::ADMIN->value, string $saveDir = 'uploads/video')
    {
        try {
            $config = [
                'default' => config('storage.default', 'local'),
                'engine'  => config('storage') ?? ['local' => []],
            ];

            // 执行文件上传
            $StorageDriver = new StorageDriver($config);
            $StorageDriver->setUploadFile('file');
            $fileName = $StorageDriver->getFileName();
            $fileInfo = $StorageDriver->getFileInfo();

            // 校验上传文件后缀
            if (!in_array(strtolower($fileInfo['ext']), config('file.file_video'))) {
                throw new \Exception('上传视频不允许上传' . $fileInfo['ext'] . '文件');
            }

            // 校验上传视频大小限制（单位 MB，0 表示不限制）
            $videoSizeLimit = (int) config('file.file_video_size', 0);
            if ($videoSizeLimit > 0 && $fileInfo['size'] > $videoSizeLimit * 1024 * 1024) {
                throw new \Exception('上传视频大小不能超过' . $videoSizeLimit . 'MB');
            }

            // 上传文件
            $saveDir = self::getUploadUrl($saveDir);
            if (!$StorageDriver->upload($saveDir)) {
                throw new \Exception($StorageDriver->getError());
            }

            // 处理文件名称
            if (strlen($fileInfo['name']) > 128) {
                $name             = substr($fileInfo['name'], 0, 123);
                $nameEnd          = substr($fileInfo['name'], strlen($fileInfo['name']) - 5, strlen($fileInfo['name']));
                $fileInfo['name'] = $name . $nameEnd;
            }

            // 写入数据库中
            $file = SysFile::create([
                'cid'         => $cid,
                'type'        => SysFileTypeEnum::VIDEO->value,
                'name'        => $fileInfo['name'],
                'uri'         => $saveDir . '/' . str_replace('\\', '/', $fileName),
                'source'      => $source,
                'source_id'   => $sourceId,
                'create_time' => datetime(),
            ]);

            // 返回结果
            return [
                'id'   => $file['id'],
                'cid'  => $file['cid'],
                'type' => $file['type'],
                'name' => $file['name'],
                'uri'  => self::getFileUrl($file['uri']),
                'url'  => $file['uri'],
            ];
        } catch (\Exception $e) {
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * 上传文件（原 UploadService::file）.
     *
     * @param mixed  $cid      分类 ID
     * @param int    $sourceId 来源 ID
     * @param int    $source   来源
     * @param string $saveDir  保存目录
     * @return array
     */
    public static function file($cid, int $sourceId = 0, int $source = SysFileSourceEnum::ADMIN->value, string $saveDir = 'uploads/file')
    {
        try {
            $config = [
                'default' => config('storage.default', 'local'),
                'engine'  => config('storage') ?? ['local' => []],
            ];

            // 执行文件上传
            $StorageDriver = new StorageDriver($config);
            $StorageDriver->setUploadFile('file');
            $fileName = $StorageDriver->getFileName();
            $fileInfo = $StorageDriver->getFileInfo();

            // 校验上传文件后缀
            if (!in_array(strtolower($fileInfo['ext']), config('file.file_file'))) {
                throw new \Exception('上传文件不允许上传' . $fileInfo['ext'] . '文件');
            }

            // 校验上传文件大小限制（单位 MB，0 表示不限制）
            $fileSizeLimit = (int) config('file.file_file_size', 0);
            if ($fileSizeLimit > 0 && $fileInfo['size'] > $fileSizeLimit * 1024 * 1024) {
                throw new \Exception('上传文件大小不能超过' . $fileSizeLimit . 'MB');
            }

            // 上传文件
            $saveDir = self::getUploadUrl($saveDir);
            if (!$StorageDriver->upload($saveDir)) {
                throw new \Exception($StorageDriver->getError());
            }

            // 处理文件名称
            if (strlen($fileInfo['name']) > 128) {
                $name             = substr($fileInfo['name'], 0, 123);
                $nameEnd          = substr($fileInfo['name'], strlen($fileInfo['name']) - 5, strlen($fileInfo['name']));
                $fileInfo['name'] = $name . $nameEnd;
            }

            // 写入数据库中
            $file = SysFile::create([
                'cid'         => $cid,
                'type'        => SysFileTypeEnum::FILE->value,
                'name'        => $fileInfo['name'],
                'uri'         => $saveDir . '/' . str_replace('\\', '/', $fileName),
                'source'      => $source,
                'source_id'   => $sourceId,
            ]);

            // 返回结果
            return [
                'id'   => $file['id'],
                'cid'  => $file['cid'],
                'type' => $file['type'],
                'name' => $file['name'],
                'uri'  => self::getFileUrl($file['uri']),
                'url'  => $file['uri'],
            ];
        } catch (\Exception $e) {
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * 上传地址.
     *
     * @param mixed $saveDir
     */
    private static function getUploadUrl($saveDir): string
    {
        return $saveDir . '/' . date('Ymd');
    }
}
