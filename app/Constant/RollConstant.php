<?php

/**
 * Note: ROLL房常量
 * Created by: PhpStorm
 * User: ken
 * Date: 2023/9/28
 * Time: 11:10
 * Description:
 */

namespace app\Constant;

class RollConstant
{
    //业务状态:1=未开始、2=进行中、3=已结束
    const STATUS_NOT_STARTED = 1;
    const STATUS_ONGOING = 2;
    const STATUS_ENDED = 3;
    public static array $rollStatusArr = [
        self::STATUS_NOT_STARTED => '未开始',
        self::STATUS_ONGOING => '进行中',
        self::STATUS_ENDED => '已结束',
    ];

    //显示状态:0=隐藏、1=展示
    const IS_SHOW_NO = 0;
    const IS_SHOW_YES = 1;
    public static array $isShowArr = [
        self::IS_SHOW_NO => '否',
        self::IS_SHOW_YES => '是',
    ];

    //价格是否改变：0=否、1=是
    const PRICE_CHANGE_NO = 0;
    const PRICE_CHANGE_YES = 1;
    public static array $priceChangeArr = [
        self::PRICE_CHANGE_NO => '否',
        self::PRICE_CHANGE_YES => '是',
    ];
}
