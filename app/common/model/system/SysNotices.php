<?php

namespace app\common\model\system;

use think\Model;


/**
 * sys_notices
 * 系统通知
 * @package app\common\model\system
 */
class SysNotices extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

}