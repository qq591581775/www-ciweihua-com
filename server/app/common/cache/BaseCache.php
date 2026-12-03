<?php

declare(strict_types=1);

namespace app\common\cache;

use think\Cache;

/**
 * 缓存基础类，用于管理缓存
 */
abstract class BaseCache extends Cache
{
    /**
     * 缓存标签.
     *
     * @var string
     */
    protected $tagName;

    public function __construct()
    {
        parent::__construct(app());
        $this->tagName = get_class($this);
    }

    /**
     * 重写父类set，自动打上标签.
     *
     * @param string $key
     * @param mixed  $value
     * @param null   $ttl
     */
    public function set($key, $value, $ttl = null): bool
    {
        return $this->store()->tag($this->tagName)->set($key, $value, $ttl);
    }

    /**
     * 清除缓存类所有缓存.
     */
    public function deleteTag(): bool
    {
        return $this->tag($this->tagName)->clear();
    }
}
