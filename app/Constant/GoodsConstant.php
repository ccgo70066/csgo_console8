<?php

/**
 * Note: 箱子常量
 * Created by: PhpStorm
 * User: ken
 * Date: 2023/9/28
 * Time: 11:10
 * Description:
 */

namespace app\Constant;

class GoodsConstant
{
    const STATUS_OFF = 0;
    const STATUS_ON = 1;
    public static array $boxStatusArr = [
        self::STATUS_OFF => '下架',
        self::STATUS_ON => '上架',
    ];

    const PRICE_CHANGE_NO = 0;
    const PRICE_CHANGE_YES = 1;
    public static array $priceChangeArr = [
        self::PRICE_CHANGE_NO => '否',
        self::PRICE_CHANGE_YES => '是',
    ];
}
