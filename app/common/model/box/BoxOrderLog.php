<?php

namespace app\common\model\box;

use app\common\model\goods\Goods;
use app\common\model\user\User;
use support\Db;
use think\Model;


/**
 * BoxOrderLog
 * 开箱订单-中奖记录
 */
class BoxOrderLog extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function user()
    {
        return $this->belongsTo(User::Class, 'user_id', 'id');
    }

    public function goods()
    {
        return $this->belongsTo(Goods::Class, 'goods_id', 'id');
    }

    public function box()
    {
        return $this->belongsTo(Box::Class, 'box_id', 'id');
    }

}