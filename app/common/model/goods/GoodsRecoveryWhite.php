<?php

namespace app\common\model\goods;

use app\common\model\user\User;
use think\Model;

/**
 * goods
 * 饰品取回白名单 goods_recovery_white
 * Class GoodsRecoveryWhite
 */
class GoodsRecoveryWhite extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = false;
    protected $deleteTime = false;

    /**
     * 所属用户
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
