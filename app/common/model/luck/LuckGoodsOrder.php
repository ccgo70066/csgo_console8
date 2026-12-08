<?php

namespace app\common\model\luck;

use app\common\model\user\User;
use app\common\model\user\UserBag;
use support\Db;
use think\Model;

/**
 * LuckGoodsOrder
 * 幸运饰品订单
 */
class LuckGoodsOrder extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function luckoods()
    {
        return $this->belongsTo(LuckGoods::Class, 'luck_goods_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::Class, 'user_id', 'id');
    }

    public function userbag()
    {
        return $this->hasMany(UserBag::class, 'relation_id', 'id');
    }
}
