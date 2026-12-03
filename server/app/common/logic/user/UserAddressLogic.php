<?php

declare(strict_types=1);

namespace app\common\logic\user;

use app\BaseLogic;
use app\common\enum\user\UserAddressIsDefaultEnum;
use app\common\exception\BusinessException;
use app\common\model\user\User;
use app\common\model\user\UserAddress;
use app\common\validate\user\UserAddressValidate;
use think\facade\Db;

/**
 * 用户收货地址逻辑
 *
 * 后台只查与删（地址内容归用户自己维护，管理员改收件人等于替用户签了一个寄不到的地址）；
 * 增删改与「设为默认」都在用户端，归属一律取登录态里的 userId。
 */
class UserAddressLogic extends BaseLogic
{
    // 列表/详情关联带出的用户列：整行 user 会把 password 哈希等 20 列一起塞进响应，界面只用用户名
    protected const USER_FIELDS = ['id', 'username'];

    // 列表与详情一起下发的派生字段：模型获取器算出来的虚拟列，不入库
    protected const LISTS_APPEND = ['is_default_desc', 'is_default_color', 'region_desc', 'address_desc'];

    /**
     * 地址汇总（不受列表筛选影响）
     *
     * @return array
     */
    public static function stat(): array
    {
        $total = UserAddress::count();
        // 有地址的用户数：COUNT(DISTINCT user_id) 一条聚合拿到底，不把 user_id 全量拉进 PHP 去重。
        // 写法要把 DISTINCT 放进字段串——think-orm 的 count() 只有一个形参，
        // 传 count('user_id', true) 或 distinct(true)->count('user_id') 都会静默退化成行数
        $owners = UserAddress::count('DISTINCT user_id');
        // 无地址的用户数走 NOT EXISTS，避免把用户与地址全量拉进 PHP 去重
        $noAddress = User::whereRaw(
            'NOT EXISTS (SELECT 1 FROM user_address a WHERE a.user_id = user.id)'
        )->count();
        $defaults = UserAddress::where('is_default', UserAddressIsDefaultEnum::YES->value)->count();

        return [
            'total'     => $total,
            'owners'    => $owners,
            'no_address' => $noAddress,
            'defaults'  => $defaults,
        ];
    }

    /**
     * 地址列表（后台）
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params): array
    {
        $where = $this->buildWhere($params, [
            'id'          => 'int',
            'user_id'     => 'int',
            'consignee'   => 'like',
            'mobile'      => 'like',
            'is_default'  => 'int',
            'create_time' => 'time',
        ]);

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $query = UserAddress::where($where);
        // 「所在地区」一个框同时命中省/市/区；闭包成组，否则 OR 会把上面所有 AND 条件冲掉
        $region = trim((string) ($params['region'] ?? ''));
        if ('' !== $region) {
            $query->where(function ($q) use ($region) {
                $q->whereLike('province|city|district', '%' . $region . '%');
            });
        }
        $query = $this->applyUserKeyword($query, trim((string) ($params['user_name'] ?? '')));

        $count = (clone $query)->count();
        $lists = $query
            ->with(['user' => fn ($q) => $q->field(self::USER_FIELDS)])
            ->append(self::LISTS_APPEND)
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->select()
            ->toArray()
        ;

        // 地址表不存用户名，这里从关联拍平一份，供后台列表与导出直接取用
        foreach ($lists as &$item) {
            $item['username'] = $item['user']['username'] ?? '';
        }
        unset($item);

        return [
            'lists' => $lists,
            'count' => $count,
        ];
    }

    /**
     * 地址详情（后台）
     *
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        $detail = UserAddress::with(['user' => fn ($q) => $q->field(self::USER_FIELDS)])
            ->where('id', (int) $params['id'])
            ->append(self::LISTS_APPEND)
            ->findOrEmpty()
            ->toArray()
        ;

        // 与 lists 同一口径拍平用户名，详情抽屉和列表行不必各自判嵌套
        if (!empty($detail)) {
            $detail['username'] = $detail['user']['username'] ?? '';
        }

        return $detail;
    }

    /**
     * 删除地址（后台，物理删除）
     *
     * 用户端与后台一致：删除即从表中物理移除，不再保留历史行。
     *
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) $params['id'])));
        if (empty($ids)) {
            throw new BusinessException('参数缺失');
        }

        // 先记下受影响的用户：删完再查就不知道原本是谁的了
        $userIds = UserAddress::where('id', 'in', $ids)->column('user_id');
        UserAddress::destroy($ids);

        // 后台删的正好是某人唯一的默认地址时同样要顶一条上来，否则这个人的地址本
        // 只剩「有地址却没默认」，下单时默认栏是空的
        foreach ($userIds as $userId) {
            self::keepDefault((int) $userId);
        }

        return true;
    }

    /**
     * 我的收货地址（用户端，不分页：单用户最多 MAX_PER_USER 条）
     *
     * @param int $userId 当前登录用户ID（来自令牌，不取请求入参）
     * @return array
     */
    public static function mine(int $userId): array
    {
        $lists = UserAddress::where('user_id', $userId)
            ->append(self::LISTS_APPEND)
            ->order(['is_default' => 'desc', 'id' => 'desc'])
            ->select()
            ->toArray()
        ;

        return ['lists' => $lists, 'count' => count($lists)];
    }

    /**
     * 新增收货地址（用户端）
     *
     * @param int   $userId
     * @param array $params
     * @return array
     */
    public static function add(int $userId, array $params): array
    {
        $owned = UserAddress::where('user_id', $userId)->count();
        if ($owned >= UserAddressValidate::MAX_PER_USER) {
            throw new BusinessException('收货地址最多保存 ' . UserAddressValidate::MAX_PER_USER . ' 条，请先删除不用的');
        }

        // 第一条无条件成默认：没有默认地址的地址本，下单时不知道该用哪一条
        $isDefault = 0 === $owned
            ? UserAddressIsDefaultEnum::YES->value
            : (int) ($params['is_default'] ?? UserAddressIsDefaultEnum::NO->value);

        $data = self::payload($params) + ['user_id' => $userId, 'is_default' => $isDefault];

        return Db::transaction(function () use ($userId, $data) {
            if (UserAddressIsDefaultEnum::YES->value === (int) $data['is_default']) {
                self::clearDefault($userId);
            }
            $address = UserAddress::create($data);

            return ['id' => (int) $address->id];
        });
    }

    /**
     * 编辑收货地址（用户端，只能改自己的）
     *
     * @param int   $userId
     * @param array $params
     * @return bool
     */
    public static function edit(int $userId, array $params): bool
    {
        $address = self::ownOrFail($userId, (int) $params['id']);

        $isDefault = (int) ($params['is_default'] ?? $address->is_default);

        Db::transaction(function () use ($userId, $address, $isDefault, $params) {
            if (UserAddressIsDefaultEnum::YES->value === $isDefault) {
                self::clearDefault($userId, (int) $address->id);
            }
            $address->save(self::payload($params) + ['is_default' => $isDefault]);
        });

        // 用户把唯一的默认标记取消了：与删除默认地址同一口径，补一条上来，
        // 地址本不该出现「有地址却没默认」
        self::keepDefault($userId);

        return true;
    }

    /**
     * 删除我的某条地址（用户端）
     *
     * 删掉的正好是默认地址时，把剩下最早的一条顶上来——「有地址却没默认」
     * 这种状态不该由用户的删除动作产生，否则下单时还要用户回头补选。
     *
     * @param int $userId
     * @param int $id
     * @return bool
     */
    public static function removeOwn(int $userId, int $id): bool
    {
        $address = self::ownOrFail($userId, $id);

        Db::transaction(function () use ($address) {
            $address->delete();
        });

        self::keepDefault($userId);

        return true;
    }

    /**
     * 设为默认地址（用户端）
     *
     * @param int $userId
     * @param int $id
     * @return bool
     */
    public static function setDefault(int $userId, int $id): bool
    {
        $address = self::ownOrFail($userId, $id);

        Db::transaction(function () use ($userId, $address) {
            self::clearDefault($userId, (int) $address->id);
            $address->save(['is_default' => UserAddressIsDefaultEnum::YES->value]);
        });

        return true;
    }

    /**
     * 「用户」关键词：EXISTS 半连接，口径与 UserTokenLogic::applyUserKeyword 一致
     *
     * 先查命中用户再拼 IN 的写法在关键词稍宽时会踩 MySQL 1390（占位符过多），
     * EXISTS 走子查询，峰值内存只有几 M。
     *
     * @param \think\db\Query $query
     * @param string          $kw
     * @return \think\db\Query
     */
    protected function applyUserKeyword(\think\db\Query $query, string $kw): \think\db\Query
    {
        if ('' === $kw) {
            return $query;
        }

        $like  = '%' . $kw . '%';
        $conds = ['u.username LIKE ?', 'u.mobile LIKE ?', 'u.nickname LIKE ?'];
        $binds = [$like, $like, $like];
        if (ctype_digit($kw)) {
            $conds[] = 'u.id = ?';
            $binds[] = (int) $kw;
        }

        return $query->whereRaw('EXISTS (SELECT 1 FROM user u WHERE u.id = user_address.user_id AND ('
            . implode(' OR ', $conds) . '))', $binds);
    }

    /**
     * 取入库字段：只认这六列，请求里多传的（user_id、id）不进表
     *
     * @param array $params
     * @return array
     */
    private static function payload(array $params): array
    {
        return [
            'consignee' => trim((string) $params['consignee']),
            'mobile'    => trim((string) $params['mobile']),
            'province'  => trim((string) $params['province']),
            'city'      => trim((string) $params['city']),
            'district'  => trim((string) $params['district']),
            'detail'    => trim((string) $params['detail']),
        ];
    }

    /**
     * 取本人的一条地址，取不到就报错（越界访问与不存在同一个文案，不透露别人有没有这条）
     *
     * @param int $userId
     * @param int $id
     * @return UserAddress
     */
    private static function ownOrFail(int $userId, int $id): UserAddress
    {
        $address = UserAddress::where(['id' => $id, 'user_id' => $userId])->findOrEmpty();
        if ($address->isEmpty()) {
            throw new BusinessException('地址不存在');
        }

        return $address;
    }

    /**
     * 清掉该用户名下的默认标记（可排除正在写入的那条）
     *
     * @param int $userId
     * @param int $exceptId
     * @return void
     */
    private static function clearDefault(int $userId, int $exceptId = 0): void
    {
        $query = UserAddress::where('user_id', $userId)->where('is_default', UserAddressIsDefaultEnum::YES->value);
        if ($exceptId > 0) {
            $query->where('id', '<>', $exceptId);
        }
        $query->update(['is_default' => UserAddressIsDefaultEnum::NO->value]);
    }

    /**
     * 名下还有地址却没有默认时，把最早的一条顶成默认
     *
     * 三个写入入口（用户端编辑取消勾选、用户端删除、后台删除）都可能把唯一的默认标记弄丢，
     * 收在这一个方法里判断，比在每处各自比较「刚删的是不是默认」可靠——后台批量删一次能
     * 跨掉多条，源头状态根本不在手上。
     *
     * @param int $userId
     * @return void
     */
    private static function keepDefault(int $userId): void
    {
        $earliest = UserAddress::where('user_id', $userId)->order('id', 'asc')->findOrEmpty();
        if ($earliest->isEmpty()) {
            return;
        }
        $hasDefault = UserAddress::where('user_id', $userId)
            ->where('is_default', UserAddressIsDefaultEnum::YES->value)
            ->count();
        if ($hasDefault > 0) {
            return;
        }
        $earliest->save(['is_default' => UserAddressIsDefaultEnum::YES->value]);
    }
}
