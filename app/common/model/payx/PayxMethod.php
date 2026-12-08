<?php

namespace app\common\model\payx;

use think\Model;

/**
 * payx_method
 * 充值渠道
 * Class PayxMethod
 */
class PayxMethod extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    /**
     * 渠道大类
     */
    const TYPE_LIST = [
        1 => 'fiat',
        2 => 'crypto',
        3 => 'giftcard',
        4 => 'skin',
    ];

    /**
     * 钱包类型
     */
    const WALLET_TYPE_LIST = [
        1 => 'phone',
        2 => 'email',
    ];

    /**
     * 关联支付公司
     */
    public function payxcompany()
    {
        return $this->belongsTo(PayxCompany::class, 'company_id', 'id');
    }

    public static function selectList()
    {
        $list = self::where('status', 1)->order('weigh asc')->field('id,name,type')->select();
        $data = [];
        foreach ($list as $item) {
            $data[$item['id']] = $item['name'];
        }
        return $data;
    }

    /**
     * 新增后事件：若未设置 weigh，则默认使用自增 id 作为 weigh
     * @param \think\Model $model
     * @return void
     */
    public static function onAfterInsert($model)
    {
        $data  = $model->getData();
        $weigh = $data['weigh'] ?? null;
        if ($weigh === null || $weigh === '' || (int)$weigh === 0) {
            $id = $model->getKey();
            if ($id) {
                self::where('id', $id)->update(['weigh' => $id]);
            }
        }
    }

}
