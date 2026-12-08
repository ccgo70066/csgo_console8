<?php

namespace app\admin\service;

use app\common\model\giftCard\GiftCardLog;
use fast\Random;
use think\facade\Db;

class GiftCardService
{
    /**
     * 生成礼品卡CDK
     * @param int $giftCartId
     * @param int $num
     * @param string $code
     * @return array
     */
    public static function createGiftCard($giftCartId, $num, $code = '')
    {
        try {
            $giftCards = [];
            for ($i = 0; $i < $num; $i++) {
                $newCode = $code;
                if (empty($code) || $code == '') {
                    $newCode = 'JKG' . $giftCartId . time() . getCodeStr(8) . Random::numeric(10);
                    $newCode = strtoupper(md5($newCode));
                }
                $giftCards[] = [
                    'gift_id' => $giftCartId,
                    'code' => $newCode,
                ];
            }

            Db::startTrans();
            $giftCardLog = new GiftCardLog();
            $giftCardLog->insertAll($giftCards);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            throw $exception;
        }
    }
}
