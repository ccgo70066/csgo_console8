<?php

declare(strict_types=1);

namespace app\common\model\statistics;

use think\Model;

/**
 * 用户每日数据统计
 */
class UserDailyStatistics extends Model
{
    protected $name = 'user_daily_statistics';
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function user()
    {
        return $this->belongsTo(\app\common\model\user\User::class, 'user_id', 'id');
    }
}
