<?php

namespace app\common\model\roll;

use app\common\model\goods\Goods;
use think\Model;

/**
 * RollGoods
 * Roll房饰品管理
 * Class RollGoods
 */
class RollGoods extends Model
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

    /**
     * 获取ROLL房的饰品
     */
    public static function getRollGoodsList($rollId)
    {
        $data = self::alias('rg')
            ->join('goods', 'goods.id=rg.goods_id')
            ->where('rg.roll_id', $rollId)
            ->order('goods.show_price', 'desc')
            ->field('rg.id,goods.name,goods.show_price')
            ->select()
            ->toArray();
        foreach ($data as &$item) {
            $item['goods_name'] = $item['name'] . '-' . $item['show_price'];
        }
        return $data;
    }

    public static function getGoodsNameArr($rollId)
    {
        $data = self::withJoin('goods')
            ->where('roll_id', $rollId)
            ->select()
            ->toArray();
        foreach ($data as &$item) {
            $item['goods_name'] = isset($item['goods']) ? $item['goods']['name'] . '-' . $item['goods']['show_price'] : '--';
        }

        $newArray = [];
        foreach ($data as $item) {
            $newArray[$item['id']] = $item['goods_name'];
        }
        return $newArray;
    }
}
