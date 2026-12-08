<?php

namespace app\common\model\goods;

use support\Db;
use think\Model;

/**
 * GoodsPriceConfig
 * 饰品价格控制
 */
class GoodsPriceConfig extends Model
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
            0 => ['title' => '启用', 'value' => '1', 'checked' => false],
            1 => ['title' => '禁用', 'value' => '0', 'checked' => true],
        ];
        return $maps;
    }

    /*
     * 获取对应价格比例-价格
     */
    public static function getGoodsPrice($price)
    {
        $where[] = ['range_min', '<=', $price];
        $where[] = ['range_max', '>', $price];
        $data = self::where($where)
            ->where('status', 1)->find();
        if (!$data) {
            $data = self::where('range_max', '<=', $price)->where('status', 1)->find();
        }
        return round($price * $data['price_ratio'], 2);
    }
}
