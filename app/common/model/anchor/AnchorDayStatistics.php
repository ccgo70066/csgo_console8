<?php

declare(strict_types=1);

namespace app\common\model\anchor;

use app\common\model\user\User;
use think\Model;

/**
 * @mixin \think\Model
 */
class AnchorDayStatistics extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function user()
    {
        return $this->belongsTo(User::Class, 'user_id', 'id');
    }

}
