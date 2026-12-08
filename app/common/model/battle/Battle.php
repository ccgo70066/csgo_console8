<?php

namespace app\common\model\battle;

use app\common\model\user\User;
use think\Model;

/**
 * Battle
 * 对战管理
 * Class Battle
 */
class Battle extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function user()
    {
        return $this->belongsTo(User::Class, 'user_id', 'id');
    }

    public function userlist()
    {
        return $this->hasMany(BattlesUser::Class, 'battles_id', 'id');
    }
}
