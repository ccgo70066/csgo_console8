<?php

namespace app\common\model\goods;

use support\Db;
use think\Model;


/**
 * goods
 * 礼物分类
 * Class GoodsCategory
 * @package app\common\model\goods
 */
class GoodsCategory extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    /**
     * 获取列表数据
     */
    public static function list()
    {
        return self::where('status', 1)->order('sort asc')->field('id,name,status')->select()->toArray();
    }

    /**
     * 获取列表数据（含禁用分类）
     */
    public static function listWithDisabled()
    {
        return self::order('sort asc')->field('id,name,status')->select()->toArray();
    }

    /**
     * 获取分类数据
     */
    public static function getCategoryArray()
    {
        return self::where('status', 1)->column('name', 'id');
    }

    /**
     * 获取已禁用的分类ID
     */
    public static function getDisabledCategoryIds()
    {
        return self::where('status', '<>', 1)->column('id');
    }

}
