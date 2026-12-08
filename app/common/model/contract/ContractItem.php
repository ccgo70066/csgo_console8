<?php

namespace app\common\model\contract;

use app\common\model\goods\Goods;
use think\Model;

/**
 * 投入饰品 contract_item
 * Class ContractItem
 */
class ContractItem extends Model
{
    // 该表无时间戳字段
    protected $createTime = false;
    protected $updateTime = false;
    protected $deleteTime = false;

    public function log()
    {
        return $this->belongsTo(ContractLog::class, 'log_id', 'id');
    }

    public function goods()
    {
        return $this->belongsTo(Goods::class, 'good_id', 'id');
    }
}
