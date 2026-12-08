<?php

namespace app\common\model\luck;

use app\common\model\goods\Goods;
use think\Model;

/**
 * LuckGoodsComfort
 * 幸运饰品安慰奖列表
 * Class LuckGoodsComfort
 */
class LuckGoodsComfort extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';


    public function goods()
    {
        return $this->belongsTo(Goods::Class, 'goods_id', 'id');
    }
}
