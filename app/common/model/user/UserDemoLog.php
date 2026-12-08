<?php

namespace app\common\model\user;

use think\Model;

/**
 * 用户演示组额度变化日志 user_demo_log
 * Class UserDemoLog
 */
class UserDemoLog extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = false;
    protected $deleteTime = false;

    /**
     * 类型信息 (对齐表注释: 1=开箱, 2=升级)
     */
    public static function getTypeList()
    {
        return [1 => '开箱', 2 => '升级'];
    }
}
