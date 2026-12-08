<?php

namespace app\common\model\luck;

use app\common\model\goods\Goods;
use support\Db;
use think\Model;


/**
 * LuckGoods
 * 幸运-饰品管理
 * Class LuckGoods
 * @package app\common\model\luck\LuckGoods
 */
class LuckGoods extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function goods()
    {
        return $this->belongsTo(Goods::class, 'goods_id', 'id');
    }

    /**
     * 获取饰品价格等级
     * 价格等级：0=普通、1=低级、2=中级、3=高级
     */
    public static function getPriceType()
    {
        $maps = [
            0 => '普通',
            1 => '低级',
            2 => '中级',
            3 => '高级',
        ];
        return $maps;
    }

    /**
     * 获取状态信息
     */
    public static function getStatusList()
    {
        $maps = [
            0=>['title'=>'上架', 'value'=>'1', 'checked'=>false],
            1=>['title'=>'下架', 'value'=>'0', 'checked'=>true],
        ];
        return $maps;
    }

}