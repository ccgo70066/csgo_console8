<?php

namespace app\common\model\log;

use app\common\model\goods\Goods;
use app\common\model\user\User;
use app\common\model\user\UserBusiness;
use think\Model;

/**
 * UserBag
 * 背包记录
 * Class UserBag
 */
class UserBag extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;


    // 定义aa_user关联
    public function user()
    {
        return $this->belongsTo(User::Class, 'user_id', 'id');
    }

    // 定义aa_user关联
    public function goods()
    {
        return $this->belongsTo(Goods::Class, 'goods_id', 'id');
    }

}
