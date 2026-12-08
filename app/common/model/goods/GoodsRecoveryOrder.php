<?php

namespace app\common\model\goods;

use app\common\model\user\User;
use support\Db;
use think\Model;

/**
 * goods
 * 用户饰品取回-v5订单
 * Class GoodsRecoveryOrder
 */
class GoodsRecoveryOrder extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function recovery()
    {
        return $this->belongsTo(GoodsRecovery::class, 'goods_recovery_id', 'id');
    }
}
