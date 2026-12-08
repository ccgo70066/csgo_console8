<?php

namespace app\common\model\user;

use app\common\model\system\Admin;
use think\Model;

/**
 * 用户演示组 user_demo
 * Class UserDemo
 */
class UserDemo extends Model
{
    // 已删除(软删除)
    const STATUS_DELETED = -1;

    // 新增演示用户时各类额度的上限
    const QUOTA_MAX = 50;

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    /**
     * 所属用户
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * 操作人
     */
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'operator', 'id');
    }

    /**
     * 获取状态信息 (1=演示中, 0=暂停中, -1=已删除)
     */
    public static function getStatusList()
    {
        return [
            0 => ['title' => '演示中', 'value' => '1', 'checked' => true],
            1 => ['title' => '暂停中', 'value' => '0', 'checked' => false],
        ];
    }
}
