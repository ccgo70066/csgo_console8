<?php

namespace app\common\model\box;

use app\common\model\goods\Goods;
use support\Db;
use think\Model;


/**
 * BoxGoodsDraft
 * 盒子-饰品-草稿
 * Class BoxGoods
 * @package app\common\model\box\BoxGoodsDraft
 */
class BoxGoodsDraft extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function goods()
    {
        return $this->belongsTo(Goods::class, 'box_id', 'id');
    }

    /**
     * 获取饰品价格等级
     * 价格等级：0=普通、1=低级、2=中级、3=高级
     */
    public static function getPriceType()
    {
        $maps = [
            0 => '普通',
            2 => '中级',
            3 => '高级',
        ];
        return $maps;
    }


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

}