<?php

namespace app\common\model\battle;

use app\common\model\user\User;
use think\Model;

/**
 * BattleRankingList
 * 对战排行榜
 * Class BattleRankingList
 */
class BattleRankingList extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function user()
    {
        return $this->belongsTo(User::Class, 'user_id', 'id');
    }
}
