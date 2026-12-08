<?php

namespace app\common\model\payx;

use think\Model;

/**
 * payx_giftcard_item
 * 礼品卡面值
 * Class PayxGiftcardItem
 */
class PayxGiftcardItem extends Model
{
    // 定义时间戳字段名（该表仅有创建时间，无更新时间）
    protected $createTime = 'created_at';
    protected $updateTime = false;

    /**
     * 关联充值渠道
     */
    public function payxmethod()
    {
        return $this->belongsTo(PayxMethod::class, 'method_id', 'id');
    }

}
