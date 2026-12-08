<?php

/**
 * Note: 对战房常量
 */

namespace app\Constant;

class BattleConstant
{
    //业务状态:1=未开始、2=进行中、3=已结束、4=对战失败
    const STATUS_NOT_STARTED = 1;
    const STATUS_ONGOING = 2;
    const STATUS_ENDED = 3;
    const STATUS_FAILED = 4;
    public static array $battleStatusArr = [
        self::STATUS_NOT_STARTED => '等待用户加入',
        self::STATUS_ONGOING => '进行中',
        self::STATUS_ENDED => '已结束',
        self::STATUS_FAILED => '对战失败',
    ];

    //游戏模式：1=常规对战、2=比惨大会、3=组队对战
    const GAME_MODE_NORMAL = 1;
    const GAME_MODE_WORSE = 2;
    const GAME_MODE_TEAM = 3;
    public static array $gameMODEArr = [
        self::GAME_MODE_NORMAL => '常规对战',
        self::GAME_MODE_WORSE => '比惨大会',
        self::GAME_MODE_TEAM => '组队对战',
    ];
}
