<?php

// 应用公共文件

/**
 * 密码加密：password_hash 的 bcrypt 算法，随机盐内嵌在哈希串里，不需要外部盐
 *
 * @param string $password 明文密码
 * @return string
 */
function create_password(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT);
}

/**
 * 密码校验：统一走 password_verify（bcrypt）
 *
 * @param string $password 明文密码
 * @param string $hash     库里存的哈希
 * @return bool
 */
function verify_password(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

/**
 * 生成登录令牌
 *
 * @param string $extra
 * @return string
 */
function create_token(string $extra = ''): string
{
    $salt        = env('project.unique_identification', 'movesay');
    $encryptSalt = md5($salt . uniqid());

    return md5($salt . $extra . time() . $encryptSalt);
}

/**
 * 是否平台超级管理员
 *
 * @param int $adminId
 * @return bool
 */
function is_super_admin(int $adminId): bool
{
    return $adminId === 1;
}

/**
 * 格式化时间，不传时间取当前时间；传时间戳或时间字符串均可
 *
 * @param int|string|null $time
 * @param string          $format
 * @return string
 */
function datetime(int|string|null $time = null, string $format = 'Y-m-d H:i:s'): string
{
    if (empty($time)) {
        $time = time();
    } elseif (!is_numeric($time)) {
        $time = strtotime((string) $time);
    }

    return date($format, (int) $time);
}

/**
 * PHP 版本是否不低于指定版本
 *
 * @param string $version
 * @return bool
 */
function compare_php(string $version): bool
{
    return version_compare(PHP_VERSION, $version) >= 0;
}

/**
 * 目录是否可写（相对应用根）
 *
 * @param string $dir
 * @return bool
 */
function check_dir_write(string $dir = ''): bool
{
    return is_writable(root_path() . '/' . $dir);
}

/**
 * 一维数组转树形结构（默认按 id/pid 组装，子节点放 sub_key_name 键下）
 *
 * @param array  $data
 * @param string $sub_key_name
 * @param string $id_name
 * @param string $parent_id_name
 * @param int    $parent_id
 * @return array
 */
function linear_to_tree(
    array $data,
    string $sub_key_name = 'sub',
    string $id_name = 'id',
    string $parent_id_name = 'pid',
    int $parent_id = 0
): array {
    $tree = [];
    foreach ($data as $row) {
        if ((int) $row[$parent_id_name] !== $parent_id) {
            continue;
        }
        $temp  = $row;
        $child = linear_to_tree($data, $sub_key_name, $id_name, $parent_id_name, (int) $row[$id_name]);
        if ($child) {
            $temp[$sub_key_name] = $child;
        }
        $tree[] = $temp;
    }

    return $tree;
}

/**
 * 递归删除目录（$delDir 为真时连目录本身一起删）
 *
 * @param string $path
 * @param bool   $delDir
 * @return bool
 */
function del_target_dir(string $path, bool $delDir): bool
{
    if (!file_exists($path)) {
        return false;
    }

    $handle = opendir($path);
    if (!$handle) {
        return file_exists($path) ? unlink($path) : false;
    }

    while (false !== ($item = readdir($handle))) {
        if ('.' === $item || '..' === $item) {
            continue;
        }
        if (is_dir($path . '/' . $item)) {
            del_target_dir($path . '/' . $item, $delDir);
        } else {
            unlink($path . '/' . $item);
        }
    }
    closedir($handle);

    return $delDir ? rmdir($path) : true;
}

/**
 * 去除富文本里的文件域名，入库只留相对路径
 *
 * @param string $content
 * @return string
 */
function clear_file_domain(string $content): string
{
    if ('' === $content) {
        return $content;
    }
    $fileUrl = rtrim(\app\common\logic\sys\SysFileLogic::getFileUrl(), '/');
    $pattern = '/<img[^>]*\bsrc=["\']' . preg_quote($fileUrl . '/', '/') . '([^"\']+)["\']/i';

    return (string) preg_replace($pattern, '<img src="/$1"', $content);
}

/**
 * 给富文本里的相对图片 / 视频地址补上文件域名
 *
 * @param string $content
 * @return string
 */
function get_file_domain(string $content): string
{
    if ('' === $content) {
        return $content;
    }
    $fileUrl   = rtrim(\app\common\logic\sys\SysFileLogic::getFileUrl(), '/');
    $imgPreg   = '/(<img .*?src=")(?!https?:\/\/)([^"]*)(".*?>)/is';
    $videoPreg = '/(<video .*?src=")(?!https?:\/\/)([^"]*)(".*?>)/is';

    $join = static fn (array $m): string => $m[1] . $fileUrl . ('/' === ($m[2][0] ?? '') ? '' : '/') . $m[2] . $m[3];
    $content = preg_replace_callback($imgPreg, $join, $content);

    return (string) preg_replace_callback($videoPreg, $join, $content);
}

/**
 * 生成业务编号：前缀 + 时间 + 随机后缀，撞库则重试
 *
 * @param string $table
 * @param string $prefix
 * @param string $field
 * @param int    $randSuffixLength
 * @param array  $pool
 * @param string $dateFormat
 * @param int    $maxRetry
 * @return string
 */
function build_sn(
    string $table,
    string $prefix = '',
    string $field = 'sn',
    int $randSuffixLength = 4,
    array $pool = [],
    string $dateFormat = 'YmdHis',
    int $maxRetry = 10
): string {
    if ($maxRetry <= 0) {
        throw new \RuntimeException("build_sn: 生成 {$table}.{$field} 失败，超过最大重试次数");
    }
    $suffix = '';
    for ($i = 0; $i < $randSuffixLength; ++$i) {
        $suffix .= empty($pool) ? rand(0, 9) : $pool[array_rand($pool)];
    }
    $sn = $prefix . date($dateFormat) . $suffix;
    // sn 在库上多是唯一索引，删除即物理删除，只查在册行即可
    $model = app()->make($table);
    if ($model->where($field, $sn)->find()) {
        return build_sn($table, $prefix, $field, $randSuffixLength, $pool, $dateFormat, $maxRetry - 1);
    }

    return $sn;
}
