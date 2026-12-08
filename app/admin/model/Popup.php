<?php

namespace app\admin\model;

use think\Model;

/**
 * popup
 * <!---->
 * 弹窗管理
 * Class Popup
 * @package app\admin\model
 */
class Popup extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    /**
     * 类型列表
     * @return array
     */
    public static function getTypeList(): array
    {
        return [
            ['title' => '未登录', 'value' => '0'],
            ['title' => '已登录', 'value' => '1'],
        ];
    }

    /**
     * 状态列表
     * @return array
     */
    public static function getStatusList(): array
    {
        return [
            ['title' => '启用', 'value' => '1'],
            ['title' => '禁用', 'value' => '0'],
        ];
    }
}
