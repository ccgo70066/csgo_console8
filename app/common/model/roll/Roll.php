<?php

namespace app\common\model\roll;

use think\Model;

/**
 * Roll
 * Roll房管理
 * Class Roll
 */
class Roll extends Model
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
            0 => ['title' => '进行中', 'value' => '2', 'checked' => false],
            1 => ['title' => '已结束', 'value' => '3', 'checked' => false],
            2 => ['title' => '未开始', 'value' => '1', 'checked' => true],
        ];
        return $maps;
    }

    /**
     * 获取状态信息
     */
    public static function getShowList()
    {
        $maps = [
            0 => ['title' => '启用', 'value' => '1', 'checked' => false],
            1 => ['title' => '禁用', 'value' => '0', 'checked' => true],
        ];
        return $maps;
    }

    /**
     * 获取ROLL房类型
     * ROLL房类型（1=官方房、2=主播房）
     */
    public static function getTypeMaps()
    {
        $maps = [
            1 => '官方',
            2 => '主播',
        ];
        return $maps;
    }
}
