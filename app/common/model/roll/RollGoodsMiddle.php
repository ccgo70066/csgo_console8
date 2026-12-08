<?php

namespace app\common\model\roll;

use app\common\model\goods\Goods;
use think\Model;

/**
 * RollGoods
 * Roll房饰品管理-中间表
 * Class RollGoods
 */
class RollGoodsMiddle extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    /**
     * 获取饰品类颜色据
     * 饰品颜色：1=金色、2=红色、3=粉色、4=紫色、5=蓝色、6=浅蓝色、7=白色
     */
    public static function getColorMaps()
    {
        $maps = [
            1 => '金色',
            2 => '紫色',
            3 => '红色',
            4 => '蓝色',
        ];
        return $maps;
    }

    public function goods()
    {
        return $this->belongsTo(Goods::class, 'goods_id', 'id');
    }
}
