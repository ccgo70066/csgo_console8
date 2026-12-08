<?php

namespace app\common\model\payx;

use think\Model;

/**
 * payx_company
 * 支付公司
 * Class PayxCompany
 */
class PayxCompany extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function setExtend_jsonAttr($value)
    {
        if (!empty($value)) {
            $value = serialize($value);
        }

        return $value;
    }

    public function getExtend_jsonAttr($value)
    {
        if (!empty($value)) {
            $value = unserialize($value);
        }

        return $value;
    }

    public static function selectList()
    {
        $list =  self::where('status', 1)->order('sort asc')->field('name,merchant_name,id')->select();
        $data = [];
        foreach ($list as $item) {
            $data[$item['id']] = $item['name'].'-'.$item['merchant_name'];
        }
        return $data;
    }

}
