<?php

namespace app\common\model\luck;

use support\Db;
use think\Model;

/**
 * LuckGoodsConfig
 * 盒子价格控制
 */
class LuckGoodsConfig extends Model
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
}
