<?php

namespace app\common\service\token;

use app\common\cache\user\UserTokenCache;
use app\common\enum\TerminalEnum;
use app\common\model\user\UserToken;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;

class UserTokenService
{
    /**
     * 设置或更新用户token.
     *
     * @param mixed $userId
     * @param mixed $terminal
     *
     * @return array|false|mixed
     *
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public static function setToken($userId, $terminal)
    {
        $terminal = TerminalEnum::normalize($terminal) ?? TerminalEnum::WEB->value;

        // 获取token延长过期的时间；配置缺失时按 7 天兜底，否则 token 会当场过期
        $duration       = (int) config('user_token.expire_duration') ?: 604800;
        $expireTime     = datetime(time() + $duration);
        $userTokenCache = new UserTokenCache();
        // 记录本次登录的浏览器/客户端标识（同命名空间，直接用）
        $browser        = UserAgentService::parse((string) request()->header('user-agent'));

        // 同一用户同一终端允许多个会话并存：每次登录新发一枚，旧令牌继续有效，
        // 两个浏览器 / 两台设备互不顶下线。登录时顺带清理该用户在该终端已过期的记录。
        UserToken::where([['user_id', '=', $userId], ['terminal', '=', $terminal]])
            ->where('expire_time', '<', datetime())
            ->delete();

        $userSession = UserToken::create([
            'user_id'     => $userId,
            'terminal'    => $terminal,
            'browser'     => $browser,
            'token'       => create_token($userId),
            'expire_time' => $expireTime,
        ]);

        return $userTokenCache->setUserInfo($userSession->token);
    }

    /**
     * 延长token过期时间.
     *
     * @param mixed $token
     *
     * @return array|false|mixed
     *
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public static function overtimeToken($token)
    {
        $userSession = UserToken::where('token', '=', $token)->find();
        if ($userSession->isEmpty()) {
            return false;
        }
        // 延长token过期时间
        $userSession->expire_time = datetime(time() + ((int) config('user_token.expire_duration') ?: 604800));
        $userSession->save();

        return (new UserTokenCache())->setUserInfo($userSession->token);
    }

    /**
     * 设置token为过期
     *
     * @param mixed $token
     *
     * @return bool
     *
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public static function expireToken($token)
    {
        $userSession = UserToken::where('token', '=', $token)
            ->find()
        ;
        if (empty($userSession)) {
            return false;
        }

        $userSession->expire_time = datetime();
        $userSession->save();

        return (new UserTokenCache())->deleteUserInfo($token);
    }

    /**
     * 让某个用户的全部登录令牌立即过期
     *
     * 找回密码后调用：密码已经变了，旧设备不能再拿着旧令牌继续用。
     * 只改 expire_time、不删行，后台「登录设备」仍能看到这些历史设备并显示已过期。
     *
     * @param int $userId
     */
    public static function expireAllTokens(int $userId): void
    {
        $tokens = UserToken::where('user_id', $userId)->column('token');
        $cache  = new UserTokenCache();

        foreach ($tokens as $token) {
            $cache->deleteUserInfo((string) $token);
        }

        UserToken::where('user_id', $userId)->update(['expire_time' => datetime()]);
    }
}
