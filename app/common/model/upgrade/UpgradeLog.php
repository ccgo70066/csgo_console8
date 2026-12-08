<?php

namespace app\common\model\upgrade;

use app\common\model\contract\ContractTier;
use app\common\model\goods\Goods;
use app\common\model\user\User;
use think\Model;

/**
 * 升级记录 upgrade_log
 * Class UpgradeLog
 */
class UpgradeLog extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'created_at';
    protected $updateTime = false;
    protected $deleteTime = false;

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function tier()
    {
        return $this->belongsTo(ContractTier::class, 'tier_id', 'id');
    }

    /**
     * 投入饰品
     */
    public function goods()
    {
        return $this->belongsTo(Goods::class, 'goods_id', 'id');
    }
}
