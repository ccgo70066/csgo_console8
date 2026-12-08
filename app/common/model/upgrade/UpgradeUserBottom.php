<?php

namespace app\common\model\upgrade;

use app\common\model\user\User;
use think\Model;

/**
 * 升级沉底 upgrade_user_bottom
 * Class UpgradeUserBottom
 */
class UpgradeUserBottom extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'created_at';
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
