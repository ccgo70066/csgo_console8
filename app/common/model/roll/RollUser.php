<?php

namespace app\common\model\roll;

use app\common\model\user\User;
use think\Model;

/**
 * RollUser
 * Roll房-用户管理
 * Class RollGoods
 */
class RollUser extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function roll()
    {
        return $this->belongsTo(Roll::Class, 'roll_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::Class, 'user_id', 'id');
    }

}
