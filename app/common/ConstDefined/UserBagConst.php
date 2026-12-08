<?php

namespace app\common\ConstDefined;

class UserBagConst
{
    const TAKE_DELIVERY_WAIT = 0;
    const TAKE_DELIVERY_DOING = 1;
    const TAKE_DELIVERY_SUCCESS = 2;
    const TAKE_DELIVERY_FAIL = 3;
    const IS_SELL_YES = 1;
    const IS_SELL_NO = 0;

    const TYPE_ALL = 0;
    const TYPE_BOX = 1;
    const TYPE_ROLL = 2;
    const TYPE_BATTLE = 3;
    const TYPE_MALL = 4;
    const TYPE_VIP = 5;
    const TYPE_GIFT_CARD = 6;
    const TYPE_CONTRACT = 7;
    const TYPE_UPGRADE = 8;
    const TYPE_OTHER = 99;

    const FROM_MALL = 1;
    const FROM_OPEN_BOX = 2;
    const FROM_ROLL = 3;
    const FROM_BATTLE = 4;
    const FROM_CONTRACT = 5;
    const FROM_UPGRADE = 6;

    public static function getFromList($key = null)
    {
        $lang = get_lang();
        $var = [
            'zh' => [
                self::FROM_OPEN_BOX => '开箱',
                self::FROM_ROLL     => 'ROLL房',
                self::FROM_BATTLE   => '对战',
                self::FROM_CONTRACT => '合约',
                self::FROM_UPGRADE  => '升级',
            ],
            'en' => [
                self::FROM_OPEN_BOX => 'Open Box',
                self::FROM_ROLL     => 'Rolls',
                self::FROM_BATTLE   => 'Battle',
                self::FROM_CONTRACT => 'Contract',
                self::FROM_UPGRADE  => 'Upgrade',
            ],
            'ru' => [
                self::FROM_OPEN_BOX => 'Открытие ящика',
                self::FROM_ROLL     => 'Rolls',
                self::FROM_BATTLE   => 'Битва',
                self::FROM_CONTRACT => 'Контракт',
                self::FROM_UPGRADE  => 'Апгрейд',
            ],
        ];;
        $maps = $var[$lang];
        if (!is_null($key)) {
            return $maps[$key] ?? '';
        } else {
            return $maps;
        }
    }

    public static function getStatusText($key, $lang = '')
    {
        $lang == '' && $lang = get_lang();
        $var = [
            '已分解' => ['en' => 'Decomposed', 'ru' => 'Разобрано'],
            '已提取' => ['en' => 'Withdrawn', 'ru' => 'Выведено'],
            '背包中' => ['en' => 'In Bag', 'ru' => 'В рюкзаке'],
        ];
        $maps = $var[$key][$lang];
        return $maps;
    }

    public static function getResourceType($key = null)
    {
        $maps = [
            self::TYPE_ALL       => '全部',
            self::TYPE_BOX       => '开箱',
            self::TYPE_ROLL      => 'ROLL房',
            self::TYPE_BATTLE    => '对战',
            self::TYPE_MALL      => '商城',
            self::TYPE_VIP       => '等级福利',
            self::TYPE_GIFT_CARD => '礼品卡',
            self::TYPE_CONTRACT  => '合约',
            self::TYPE_UPGRADE   => '升级',
            self::TYPE_OTHER     => '其他',
        ];
        if (!is_null($key)) {
            return $maps[$key];
        } else {
            return $maps;
        }
    }


    public static function getTakeDelivery($key = null)
    {
        $maps = [
            self::TAKE_DELIVERY_WAIT    => '待取回',
            self::TAKE_DELIVERY_DOING   => '取回中',
            self::TAKE_DELIVERY_SUCCESS => '取回成功',
            self::TAKE_DELIVERY_FAIL    => '取回失败(已退回)'
        ];
        if (!is_null($key)) {
            return $maps[$key];
        } else {
            return $maps;
        }
    }

    public static function getIsSell($key = null)
    {
        $maps = [
            self::IS_SELL_NO  => '待分解',
            self::IS_SELL_YES => '已分解',
        ];
        if (!is_null($key)) {
            return $maps[$key];
        } else {
            return $maps;
        }
    }
}
