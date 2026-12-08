<?php

namespace app\common\model\battle;

use app\common\model\user\User;
use think\Model;

/**
 * BattlesUser
 * 对战房-参与者
 * Class BattlesUser
 */
class BattlesUser extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function battle()
    {
        return $this->belongsTo(Battle::Class, 'battles_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::Class, 'user_id', 'id');
    }

    public function log()
    {
        return $this->hasMany(BattlesLog::Class, 'battles_id', 'battles_id');
    }

}
