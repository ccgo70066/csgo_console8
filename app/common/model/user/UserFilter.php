<?php

namespace app\common\model\user;

use think\Model;

/**
 */
class UserFilter extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = false;
    protected $deleteTime = false;

    /**
     * 默认规则json
     */
    public static function getDefaultCondition(): array
    {
        return [
            ['type' => 'vip_level', 'operator' => '>=', 'value' => 1, 'switch' => 0],
            ['type' => 'register_days', 'operator' => '>=', 'value' => 1, 'switch' => 0],
            ['type' => 'invite_count', 'operator' => '>=', 'value' => 1, 'switch' => 0],
            ['type' => 'last_login_date', 'operator' => '>=', 'value' => 1, 'switch' => 0],
            ['type' => 'unbox_amount', 'operator' => '>=', 'value' => 1, 'switch' => 0],
            ['type' => 'battle_amount', 'operator' => '>=', 'value' => 1, 'switch' => 0],
            ['type' => 'today_play_amount', 'operator' => '>=', 'value' => 1, 'switch' => 0],
            ['type' => 'yesterday_play_amount', 'operator' => '>=', 'value' => 1, 'switch' => 0],
            ['type' => 'custom_play_amount', 'operator' => '>=', 'value' => 1, 'start' => '', 'end' => '', 'switch' => 0],
            ['type' => 'total_play_amount', 'operator' => '>=', 'value' => 1, 'switch' => 0],
            ['type' => 'today_pay_amount', 'operator' => '>=', 'value' => 1, 'switch' => 0],
            ['type' => 'yesterday_pay_amount', 'operator' => '>=', 'value' => 1, 'switch' => 0],
            ['type' => 'total_pay_amount', 'operator' => '>=', 'value' => 1, 'switch' => 0],
        ];
    }

    /**
     * 规则类型定义 (页面展示名称/单位)
     */
    public static function getConditionTypes(): array
    {
        return [
            'vip_level'             => ['title' => 'VIP等级', 'unit' => ''],
            'register_days'         => ['title' => '注册天数', 'unit' => '天'],
            'invite_count'          => ['title' => '邀请用户数', 'unit' => '人'],
            'last_login_date'       => ['title' => '上次登陆距现在', 'unit' => '天'],
            'unbox_amount'          => ['title' => '开箱流水', 'unit' => ''],
            'battle_amount'         => ['title' => '对战流水', 'unit' => ''],
            'today_play_amount'     => ['title' => '当日游戏流水', 'unit' => ''],
            'yesterday_play_amount' => ['title' => '昨日游戏流水', 'unit' => ''],
            'custom_play_amount'    => ['title' => '游戏流水', 'unit' => '', 'date' => 1],
            'total_play_amount'     => ['title' => '总游戏流水', 'unit' => ''],
            'today_pay_amount'      => ['title' => '当日充值', 'unit' => ''],
            'yesterday_pay_amount'  => ['title' => '昨日充值', 'unit' => ''],
            'total_pay_amount'      => ['title' => '总充值', 'unit' => ''],
        ];
    }

    /**
     * 规则操作符定义
     */
    public static function getOperators(): array
    {
        return [
            '>=' => '大于等于',
            '='  => '等于',
            '<=' => '小于等于',
        ];
    }

    /**
     * 获取状态信息
     */
    public static function getStatusList(): array
    {
        return [
            0 => ['title' => '启用', 'value' => '1', 'checked' => true],
            1 => ['title' => '禁用', 'value' => '0', 'checked' => false],
        ];
    }
}
