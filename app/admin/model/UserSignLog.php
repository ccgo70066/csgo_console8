<?php

namespace app\admin\model;

use app\common\model\user\User;
use think\Model;

/**
 * user_sign_log
 * 签到记录
 * Class UserSignLog
 * @package app\admin\model
 */
class UserSignLog extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;


    // 定义aa_user关联
    public function user()
    {
        return $this->hasOne(User::Class, 'id', 'user_id')->bind(['nickname','uid']);
    }
}
