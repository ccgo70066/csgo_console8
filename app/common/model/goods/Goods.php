<?php

namespace app\common\model\goods;

use app\common\ConstDefined\GoodsConst;
use support\Db;
use think\Model;

/**
 * goods
 * 礼物管理
 * Class Goods
 * @package app\common\model\goods
 */
class Goods extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    public function category()
    {
        return $this->belongsTo('GoodsCategory', 'category_id', 'id');
    }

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

    /**
     * 获取饰品-外观
     * 饰品-外观：1=崭新出厂、2=略有磨损、3=久经沙场、4=破损不堪、5=战痕累累、6=无涂装
     */
    public static function getExterior()
    {
        return GoodsConst::getExterior();
    }

    /**
     * 获取饰品-类别
     * 饰品-类别：1=普通、2=StatTrak™、3=纪念品、4=★、5=★ StatTrak™
     */
    public static function getQuality()
    {
        return GoodsConst::getQuality();
    }

    /**
     * 获取饰品-颜色
     * 饰品-颜色：1=金色、2=红色、3=粉色、4=紫色、5=蓝色、6=浅蓝色、7=白色
     */
    public static function getColor()
    {
        return GoodsConst::getColorText();
    }

    /**
     * 获取饰品-品质
     * 品质：1=大师、2=违禁、3=隐秘、4=保密、5=受限、6=军规级、7=工业级、8=消费级、8=非凡、10=卓越、11=奇异、12=高级、13=普通级
     */
    public static function getRarity()
    {
        return GoodsConst::getRarity();
    }

    public static function rarityToColor()
    {
        return GoodsConst::rarityToColor();
    }
}
