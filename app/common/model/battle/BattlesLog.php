<?php

namespace app\common\model\battle;

use app\common\model\box\Box;
use app\common\model\goods\Goods;
use app\common\model\user\User;
use think\Model;

/**
 * BattlesLog
 * 对战记录
 * Class RollLog
 */
class BattlesLog extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function battle()
    {
        return $this->belongsTo(Battle::Class, 'battles_id', 'id');
    }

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
