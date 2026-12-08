<?php

namespace app\common\model\upgrade;

use think\Model;

/**
 * 升级分级 upgrade_level
 * Class UpgradeLevel
 */
class UpgradeLevel extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = false;
    protected $deleteTime = false;

    /**
     * 获取状态信息
     */
    public static function getStatusList()
    {
        return [
            0 => ['title' => '正常', 'value' => '1', 'checked' => true],
            1 => ['title' => '禁用', 'value' => '0', 'checked' => false],
        ];
    }
}
