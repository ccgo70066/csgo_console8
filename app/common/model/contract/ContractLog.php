<?php

namespace app\common\model\contract;

use app\common\model\goods\Goods;
use app\common\model\user\User;
use think\Model;

/**
 * 合约记录 contract_log
 * Class ContractLog
 */
class ContractLog extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';
    protected $deleteTime = false;

    protected $type = [
        'snap_config' => 'json',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function tier()
    {
        return $this->belongsTo(ContractTier::class, 'tier_id', 'id');
    }

    /**
     * 命中饰品
     */
    public function target()
    {
        return $this->belongsTo(Goods::class, 'target_id', 'id');
    }

    /**
     * 补偿饰品
     */
    public function segment()
    {
        return $this->belongsTo(Goods::class, 'segment_id', 'id');
    }
}
