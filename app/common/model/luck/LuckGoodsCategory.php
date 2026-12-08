<?php

namespace app\common\model\luck;

use support\Db;
use think\Model;

/**
 * LuckGoodsCategory
 * 幸运饰品分类
 * Class LuckGoodsCategory
 * @package app\common\model\luck
 */
class LuckGoodsCategory extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    /**
     * 获取列表数据
     */
    public static function list()
    {
        return self::where('status', 1)->order('sort asc')->field('id,name,goods_category_ids')->select()->toArray();
    }

    /**
     * 获取分类数据
     */
    public static function getCategoryArray()
    {
        return self::where('status', 1)->order('sort asc')->column('name', 'id');
    }
}
