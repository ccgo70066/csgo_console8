<?php

namespace app\common\model\log;

use app\common\model\user\User;
use think\Model;

/**
 * UserBag
 * 背包记录
 * Class UserBag
 */
class UserBlockLog extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function user()
    {
        return $this->belongsTo(User::Class, 'user_id', 'id');
    }

}
