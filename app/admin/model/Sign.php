<?php

namespace app\admin\model;

use think\Model;


/**
 * sign
 * <!---->
 * 签到管理
 * Class Sign
 * @package app\admin\model
 */
class Sign extends Model
{

    

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    

        public function setJsonAttr($value)
    {
        if (!empty($value) && is_array($value)) {
            $arr = [];
            foreach ($value['key'] as $key => $elem) {
                $arr[$elem] = $value['value'][$key];
            }

            $value = json_encode($arr,JSON_UNESCAPED_UNICODE);
        }

        return $value ?: json_encode([]);
    }

    public function getJsonAttr($value)
    {
        if (!empty($value) && is_string($value)) {
            $value = json_decode($value, true);
        }

        return $value;
    }

}