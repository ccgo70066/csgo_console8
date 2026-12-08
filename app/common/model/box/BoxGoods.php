<?php

namespace app\common\model\box;

use support\Db;
use think\Model;


/**
 * BoxGoods
 * 盒子-饰品管理
 * Class BoxGoods
 * @package app\common\model\box\BoxGoods
 */
class BoxGoods extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    public function goods()
    {
        return $this->belongsTo('app\common\model\goods\Goods', 'box_id', 'id');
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
            0=>['title'=>'启用', 'value'=>'1', 'checked'=>false],
            1=>['title'=>'禁用', 'value'=>'0', 'checked'=>true],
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