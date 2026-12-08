<?php

namespace app\common\model\payx;

use think\Model;
use app\common\model\user\User;

/**
 * payx_promocode
 * 促销码
 * Class PayxPromocode
 */
class PayxPromocode extends Model
{
    // 定义时间戳字段名（该表仅有创建时间，无更新时间）
    protected $createTime = 'create_time';
    protected $updateTime = false;

    /**
     * 优惠类型
     */
    const TYPE_LIST = [
        1 => '比例',
        2 => '固定',
    ];

    /**
     * 关联所属用户
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

}
