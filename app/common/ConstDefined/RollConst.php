<?php

namespace app\common\ConstDefined;
class RollConst
{
    const ROLL_STATUS_WAIT_START = 1;
    const ROLL_STATUS_RUNNING  = 2;
    const ROLL_STATUS_COMPLETED = 3;
    const ROLL_STATUS_LOTTERY = 4;
    
    /**
     * 获取ROLL房类型
     * ROLL房类型（1=官方房、2=主播房）
     */
    public static function getType()
    {
        $maps = [
            1 => '官方',
            2 => '主播',
        ];
        return $maps;
    }
    
}