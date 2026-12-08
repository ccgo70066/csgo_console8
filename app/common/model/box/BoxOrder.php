<?php

namespace app\common\model\box;

use app\common\model\user\User;
use app\common\model\user\UserBag;
use support\Db;
use think\Model;


/**
 * BoxOrder
 * 开箱订单
 */
class BoxOrder extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function box()
    {
        return $this->belongsTo(Box::Class, 'box_id', 'id');
    }

    public function log()
    {
        return $this->hasMany(BoxOrderLog::Class, 'box_order_id', 'id');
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