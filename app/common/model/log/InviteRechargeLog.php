<?php

namespace app\common\model\log;

use app\common\model\user\User;
use app\common\model\user\UserBusiness;
use think\Model;

/**
 * Invite
 * 提成记录
 * Class UserBag
 */
class InviteRechargeLog extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function user()
    {
        return $this->belongsTo(User::Class, 'user_id', 'id');
    }

    public function subUser()
    {
        return $this->belongsTo(User::Class, 'sub_user_id', 'id');
    }

}
