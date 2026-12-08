<?php

namespace app\common\model\box;

use think\facade\Db;
use think\Model;

/**
 * goods
 * 礼物管理
 * Class Goods
 * @package app\common\model\goods
 */
class Box extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    public function category()
    {
        return $this->belongsTo('BoxCategory', 'category_id', 'id');
    }

    /**
     * 获取列表数据
     */
    public static function list($play_type = [1, 4])
    {
        return self::where('status', 1)
            ->whereIn('play_type', $play_type)
            ->order('sort asc')
            ->field('id,name')
            ->select()
            ->toArray();
    }

    /**
     * 获取饰品开箱类型
     * 开箱类型：1=常规开箱、2=幸运开箱、3=开箱对战、4=免费开箱
     */
    public static function getOpenType()
    {
        $maps = [
            1 => '常规开箱',
            2 => '幸运开箱',
            3 => '开箱对战',
            4 => '免费开箱',
        ];
        return $maps;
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
     * 封面类型：1=普通、2=视频
     */
    public static function getCoverTypeArray()
    {
        $maps = [
            1 => '普通',
            2 => '视频',
        ];
        return $maps;
    }

    /**
     * 游戏模式：1=常规对战、2=比惨大会、3=组队对战
     */
    public static function getGameModeArray()
    {
        $maps = [
            1 => '常规对战',
            2 => '比惨大会',
            3 => '组队对战',
        ];
        return $maps;
    }

    public static function getFilterList()
    {
        $maps = Db::name('user_filter')->where('status', 1)->column('id,name', 'id');
        return $maps;
    }

    public static function getAdrenalineList()
    {
        $maps = [
            1 => '低',
            2 => '中',
            3 => '高',
            4 => '疯狂',
        ];
        return $maps;
    }
}
