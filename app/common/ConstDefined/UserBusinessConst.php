<?php

namespace app\common\ConstDefined;

class UserBusinessConst
{
    // 定义来源常量
    const FROM_RECHARGE = 10;             // 充值
    const FROM_INVITE = 11;             // 邀请
    const FROM_RECYCLE = 12;             // 回收
    const FROM_SIGN_IN = 13;             // 签到
    const FROM_ADD_SCORE = 14;             // 上分
    const FROM_RED_PACKET_REGISTER = 15;             // 注册红包
    const FROM_VIP_GIFT = 16;             // Vip赠送
    const FROM_RED_PACKET = 17;             // 红包
    const FROM_RECHARGE_GIFT = 18;             // 促销码赠送
    const FROM_FIRST_RECHARGE_GIFT = 19;             // 首充赠送
    const FROM_UNBOX = 20;             // 开箱
    const FROM_DREAM_CHASE = 21;             // 追梦
    const FROM_BATTLE = 22;             // 对战
    const FROM_ROLL_ROOM = 23;             // ROLL房
    const FROM_EXCHANGE_POINTS = 24;             // 兑换积分
    const FROM_DEDUCT_SCORE = 25;             // 下分
    const FROM_MISSION_REWARD = 26;             // 任务奖励
    const FROM_MALL = 30;             // 商城
    const FROM_BATTLE_RETURN = 31;             // 对战返还
    const FROM_RECHARGE_USDT = 32;             // USDT充值赠送
    const FROM_UPGRADE = 33;                   // 饰品升级

    /**
     * //            $v['amount_change'] = ($v['origin_amount']-$v['amount']);
     * //            if ($v['from'] == 10 || $v['from'] == 9) $v['from'] = '充值';
     * if ($v['from'] == 10 || $v['from'] == 9) $v['from'] = '兑换';
     * //            if ($v['from'] == 9) $v['from'] = '充值';
     * if ($v['from'] == 11) $v['from'] = '邀请奖励';
     * if ($v['from'] == 12) $v['from'] = '分解';
     * if ($v['from'] == 13) $v['from'] = '签到';
     * if ($v['from'] == 15) $v['from'] = '注册红包';
     * if ($v['from'] == 16) $v['from'] = 'Vip赠送';
     * if ($v['from'] == 17) $v['from'] = '红包';
     * //            if ($v['from'] == 18) $v['from'] = '充值赠送';
     * if ($v['from'] == 18) $v['from'] = '赠送';
     * //            if ($v['from'] == 19) $v['from'] = '首充赠送';
     * if ($v['from'] == 19) $v['from'] = '赠送';
     * if ($v['from'] == 20) $v['from'] = '开箱';
     * //            if ($v['from'] == 22) $v['from'] = '对战';
     * if ($v['from'] == 22) $v['from'] = '其他';
     * if ($v['from'] == 23) $v['from'] = 'ROLL房';
     * if ($v['from'] == 14) $v['from'] = '赠送';
     * if ($v['from'] == 25) $v['from'] = '惩罚';
     * if ($v['from'] == 26) $v['from'] = '任务奖励';
     * if ($v['from'] == 30) $v['from'] = '商城';
     * if ($v['from'] == 31) $v['from'] = '幸运饰品';
     */
    const TYPE_AMOUNT = 'amount';
    const TYPE_MALL_AMOUNT = 'mall_amount';

    public static function getFromList($key = null, $lang = null)
    {
        $lang == null && $lang = get_lang();
        switch ($lang) {
            case 'en':
                $list = [
                    self::FROM_RECHARGE      => 'Deposit',
                    self::FROM_RECHARGE_GIFT => 'Promo Code Bonus',
                    self::FROM_RECHARGE_USDT => 'USDT Deposit Bonus',
                    self::FROM_INVITE        => 'Invite',
                    self::FROM_RECYCLE       => 'Decompose',
                    self::FROM_UNBOX         => 'Open Box',
                    self::FROM_BATTLE        => 'Join Battle',
                    self::FROM_BATTLE_RETURN => 'Battle Refund',
                    self::FROM_ROLL_ROOM     => 'Rolls',
                    self::FROM_ADD_SCORE     => 'Official Reward',
                    self::FROM_DEDUCT_SCORE  => 'Official Punishment',
                    self::FROM_UPGRADE       => 'Upgrade',
                ];
                break;
            case 'ru':
                $list = [
                    self::FROM_RECHARGE      => 'Пополнение',
                    self::FROM_RECHARGE_GIFT => 'Пополнение с помощью промо-кода',
                    self::FROM_RECHARGE_USDT => 'Бонус за пополнение USDT',
                    self::FROM_INVITE        => 'Приглашение',
                    self::FROM_RECYCLE       => 'Разбор',
                    self::FROM_UNBOX         => 'Открытие ящика',
                    self::FROM_BATTLE        => 'Участие в битве',
                    self::FROM_BATTLE_RETURN => 'Возврат после битвы',
                    self::FROM_ROLL_ROOM     => 'Rolls',
                    self::FROM_ADD_SCORE     => 'Официальная награда',
                    self::FROM_DEDUCT_SCORE  => 'Официальная наказание',
                    self::FROM_UPGRADE       => 'Апгрейд',
                ];
                break;
            default :
                $list = [
                    self::FROM_RECHARGE      => '充值',
                    self::FROM_RECHARGE_GIFT => '促销码赠送',
                    self::FROM_RECHARGE_USDT => 'USDT充值赠送',
                    self::FROM_INVITE        => '邀请',
                    self::FROM_RECYCLE       => '分解',
                    self::FROM_UNBOX         => '开箱',
                    self::FROM_BATTLE        => '参与对战',
                    self::FROM_BATTLE_RETURN => '对战退回',
                    self::FROM_ROLL_ROOM     => 'roll房',
                    self::FROM_ADD_SCORE     => '官方奖励',
                    self::FROM_DEDUCT_SCORE  => '官方惩罚',
                    self::FROM_UPGRADE       => '饰品升级',
                ];
        }
        if (!is_null($key)) {
            return $list[$key] ?? '';
        } else {
            return $list;
        }
    }
}
