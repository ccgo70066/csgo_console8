<?php

namespace app\common\model\rechargeCard;

use app\common\model\goods\Goods;
use think\Model;

/**
 * RechargeCard
 * 充值卡密管理
 * Class RechargeCard
 */
class RechargeCard extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    /**
     * 获取状态信息
     */
    public static function getStatusList()
    {
        $maps = [
            0=>['title'=>'启用', 'value'=>'1', 'checked'=>false],
            1=>['title'=>'禁用', 'value'=>'0', 'checked'=>true],
        ];
        return $maps;
    }

    public function goods() {
        return $this->belongsTo(Goods::class, 'goods_id', 'id');
    }
}
