<?php

namespace app\common\cache\admin;

use app\common\cache\BaseCache;
use app\common\logic\admin\AdminMenuLogic;

/**
 * 管理员权限缓存
 */
class AdminAuthCache extends BaseCache
{
    private $prefix         = 'admin_auth_';
    private $authConfigList = [];
    private $cacheMd5Key    = '';      // 权限文件MD5的key
    private $cacheAllKey    = '';      // 全部权限的key
    private $cacheUrlKey    = '';       // 管理员的url缓存key
    private $authMd5        = '';          // 权限文件MD5的值
    private $adminId        = '';

    public function __construct($adminId = '')
    {
        parent::__construct();

        $this->adminId = $adminId;
        // 全部权限
        $this->authConfigList = AdminMenuLogic::getAllAuth();
        // 当前权限配置文件的md5
        $this->authMd5 = md5(json_encode($this->authConfigList));

        $this->cacheMd5Key = $this->prefix . 'md5';
        $this->cacheAllKey = $this->prefix . 'all';
        $this->cacheUrlKey = $this->prefix . 'url_' . $this->adminId;

        $cacheAuthMd5 = $this->get($this->cacheMd5Key);
        $cacheAuth    = $this->get($this->cacheAllKey);
        // 权限配置和缓存权限对比，不一样说明权限配置文件已修改，清理缓存
        if ($this->authMd5 !== $cacheAuthMd5 || empty($cacheAuth)) {
            $this->deleteTag();
        }
    }

    /**
     * 获取管理权限uri.
     *
     * @return array|mixed
     */
    public function getAdminUri()
    {
        // 从缓存获取，直接返回
        $urisAuth = $this->get($this->cacheUrlKey);
        if ($urisAuth) {
            return $urisAuth;
        }

        // 获取角色关联的菜单id(菜单或权限)
        $urisAuth = AdminMenuLogic::getAuthByAdminId($this->adminId);
        if (empty($urisAuth)) {
            return [];
        }

        $this->set($this->cacheUrlKey, $urisAuth, 3600);

        // 保存到缓存并读取返回
        return $urisAuth;
    }

    /**
     * 获取全部权限uri.
     *
     * @return array|mixed
     */
    public function getAllUri()
    {
        $cacheAuth = $this->get($this->cacheAllKey);
        if ($cacheAuth) {
            return $cacheAuth;
        }
        // 获取全部权限
        $authList = AdminMenuLogic::getAllAuth();
        // 保存到缓存并读取返回
        $this->set($this->cacheMd5Key, $this->authMd5);
        $this->set($this->cacheAllKey, $authList);

        return $authList;
    }

    /**
     * 清理管理员缓存.
     *
     * @return bool
     */
    public function clearAuthCache()
    {
        $this->tag($this->cacheUrlKey)->clear();

        return true;
    }
}
