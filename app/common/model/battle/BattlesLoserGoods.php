<?php

namespace app\common\model\battle;

use app\common\model\goods\Goods;
use think\Model;

/**
 * BattlesLoserGoods
 * 对战-失败者安慰奖列表
 * Class BattlesLoserGoods
 */
class BattlesLoserGoods extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';


    public function goods()
    {
        return $this->belongsTo(Goods::Class, 'goods_id', 'id');
    }
}
