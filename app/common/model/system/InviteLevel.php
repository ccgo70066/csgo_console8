<?php

namespace app\common\model\system;

use support\Db;
use think\Model;


/**
 * MarketLevel
 * 推广等级设置
 */
class InviteLevel extends Model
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
            0=>['title'=>'启用', 'value'=>'1', 'checked'=>false],
            1=>['title'=>'禁用', 'value'=>'0', 'checked'=>true],
        ];
        return $maps;
    }

}