<?php

namespace app\common\cache\user;

use app\common\cache\BaseCache;
use app\common\model\user\User;
use app\common\model\user\UserToken;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;

class UserTokenCache extends BaseCache
{
    private $prefix = 'token_user_';

    /**
     * 通过token获取缓存用户信息.
     *
     * @param mixed $token
     *
     * @return array|false|mixed
     *
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function getUserInfo($token)
    {
        // 直接从缓存获取
        $userInfo = $this->get($this->prefix . $token);
        if ($userInfo) {
            return $userInfo;
        }

        // 从数据获取信息被设置缓存(可能后台清除缓存）
        $userInfo = $this->setUserInfo($token);
        if ($userInfo) {
            return $userInfo;
        }

        return false;
    }

    /**
     * 通过有效token设置用户信息缓存.
     *
     * @param mixed $token
     *
     * @return array|false|mixed
     *
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function setUserInfo($token)
    {
        $userSession = UserToken::where([['token', '=', $token], ['expire_time', '>', datetime()]])->find();
        if (empty($userSession)) {
            return [];
        }

        $user = User::where('id', '=', $userSession->user_id)
            ->find()
        ;

        $userInfo = [
            'user_id'     => $user->id,
            'nickname'    => $user->nickname,
            'token'       => $token,
            'sn'          => $user->sn,
            'mobile'      => $user->mobile,
            'email'       => $user->email,
            'avatar'      => $user->avatar_desc,
            'terminal'    => $userSession->terminal,
            'expire_time' => $userSession->expire_time,
        ];

        // ttl 用剩余秒数（文件驱动只认 int），且直接返回刚组装的 info：
        // 原来的 return $this->getUserInfo() 在缓存写入失败时会递归回本方法。
        $ttl = max(1, (int) strtotime((string) $userSession->expire_time) - time());
        $this->set($this->prefix . $token, $userInfo, $ttl);

        return $userInfo;
    }

    /**
     * 删除缓存.
     *
     * @param mixed $token
     *
     * @return bool
     */
    public function deleteUserInfo($token)
    {
        return $this->delete($this->prefix . $token);
    }
}
