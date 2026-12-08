<?php

namespace app\common\model\contract;

use app\common\model\goods\Goods;
use think\Model;

/**
 * 合约饰品 contract_goods
 * Class ContractGoods
 */
class ContractGoods extends Model
{
    // 该表无时间戳字段
    protected $createTime = false;
    protected $updateTime = false;
    protected $deleteTime = false;

    public function goods()
    {
        return $this->belongsTo(Goods::class, 'goods_id', 'id');
    }
}
