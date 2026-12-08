<?php

namespace app\admin\service;

use app\common\model\rechargeCard\RechargeCardLog;
use fast\Random;
use think\facade\Db;

class RechargeCardService
{
    /**
     * 生成卡密
     * @param int $giftCartId
     * @param int $num
     * @param string $code
     * @return array
     */
    public static function createRechargeCard($rechargeCartId, $num)
    {
        try {
            $cards = [];
            for ($i = 0; $i < $num; $i++) {
                $newCode = 'JKK' . $rechargeCartId . time() . getCodeStr(8) . Random::numeric(10);
                $cards[] = [
                    'recharge_card_id' => $rechargeCartId,
                    'code' => strtoupper(md5($newCode)),
                ];
            }

            Db::startTrans();
            $rechargeCardLog = new RechargeCardLog();
            $rechargeCardLog->insertAll($cards);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            throw $exception;
        }
    }
}
