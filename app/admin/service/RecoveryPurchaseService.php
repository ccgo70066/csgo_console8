<?php

namespace app\admin\service;

use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsRecovery as GoodsRecoveryModel;
use app\common\model\goods\GoodsRecoveryOrder;
use app\common\service\V5Service;
use support\exception\BusinessException;

/**
 * 饰品取回采购服务（即时采购 / 预约采购）
 * 承载取回审核通过后的完整下单链路：V5 查价与采购方式判定、商户余额校验、
 * V5 采购单创建、取回订单记录落库、采购方式文案
 * 服务层只负责下单与返回待更新字段，由调用方带 where 条件统一更新 goods_recovery
 */
class RecoveryPurchaseService
{
    /** 采购方式：即时采购（V5有在售库存，按实时报价下单） */
    const PURCHASE_TYPE_NORMAL = 0;

    /** 采购方式：预约采购（V5无在售库存，下单预约到货后采购） */
    const PURCHASE_TYPE_RESERVE = 1;

    /**
     * 批量创建取回订单（自动审核 / 批量审核入口）
     * V5 在售库存为 0 时即时采购无法成交，转为预约采购，且不做余额与亏损校验
     * @param $data ['id' => 取回申请ID]
     * @return void
     */
    public static function batchCreateRecoveryOrder($data)
    {
        try {
            $with = [
                'goods',
            ];
            $model = new GoodsRecoveryModel();
            $goodsRecovery = $model->with($with)->find($data['id']);
            if (empty($goodsRecovery)) {
                throw new BusinessException(__('取回饰品信息错误，稍后再试'));
            }
            if ($goodsRecovery['status'] <> 0) {
                throw new BusinessException(__('取回饰品状态错误，请刷新列表'));
            }

            $goodsRecovery['marketHashName'] = $goodsRecovery['goods']['market_hash_name'];
            unset($data['goods']);

            $v5 = new V5Service();
            $result = $v5->queryOnSaleItems($goodsRecovery['marketHashName']);

            debugLogMysql('auto_check_recovery', $result);

            // 响应结构异常（data为null或items缺失）不能当成无库存，否则会误开一笔不可撤回的预约采购单
            if (!is_array($result) || !isset($result['items']) || !is_array($result['items'])) {
                throw new BusinessException(__('查询V5在售明细异常，稍后再试'));
            }
            $items = $result['items'];
            unset($result);

            //在售库存为0：即时采购无法成交，转为V5预约采购（不校验商户余额与亏损）
            if (empty($items)) {
                debugLogMysql('auto_check_recovery', '饰品（' . $goodsRecovery['marketHashName'] . '）无在售库存，转预约采购');

                $post = self::passRecoveryOrder($goodsRecovery, 0, self::PURCHASE_TYPE_RESERVE);
                //更新饰品取回信息
                $model->where('id', $data['id'])->update($post);
                return;
            }

            $v5Goods['minSellPrice'] = min(array_column($items, 'sellPrice'));
            $v5Goods['onSaleStock'] = count($items);
            $goodsName = $items[0]['marketHashName'];

            // V5报价（minSellPrice）为人民币元，换算成美元后与平台价同币种比较，取回利润才准确
            $rmbPrice = $v5Goods['minSellPrice'];
            if (round(($goodsRecovery['recovery_price'] - GoodsService::rmbToUsd($rmbPrice)), 2) < 0) {
                //更新饰品取回信息
                $model->where('id', $data['id'])->update(['is_process' => 3]);

                throw new BusinessException(__('饰品（' . $goodsName . '）取回亏损，批量处理跳过'));
            }

            //检查v5账户余额是否足够、创建采购V5订单（V5按人民币元报价）并落订单记录
            $post = self::passRecoveryOrder($goodsRecovery, $rmbPrice);

            //更新饰品取回信息
            $model->where('id', $data['id'])->update($post);
        } catch (\Exception|BusinessException $exception) {
            error_log_out($exception);
            debugLogMysql('auto_check_recovery', $exception->getMessage(), $exception->getTraceAsString());
            dump($exception->getMessage());
//            throw $exception;
        }
    }

    /**
     * 审核通过：换算采购价、创建V5采购订单（即时/预约）并落订单记录
     * 幂等：同一取回申请已存在 v5_order_no 时不再下单，直接复用原订单号与原采购价并返回待更新状态
     * @param array|GoodsRecoveryModel $goodsRecovery 取回申请（需含 id/user_id/order_no/recovery_price）
     * @param float|string $purchaseRmb 采购价（人民币元），预约采购传空值时按本地饰品成本估算
     * @param int $purchaseType 采购方式：0=即时采购、1=预约采购
     * @return array 待更新 goods_recovery 的字段
     */
    public static function passRecoveryOrder($goodsRecovery, $purchaseRmb, $purchaseType = self::PURCHASE_TYPE_NORMAL)
    {
        // 幂等：已存在V5采购订单说明上次下单成功但 goods_recovery 未落终态（接口超时/写库异常），
        // 复用原订单号与原采购价，避免MQ重投或重复点击重复下单造成资损
        $existOrder = GoodsRecoveryOrder::where('goods_recovery_id', $goodsRecovery['id'])
            ->where('v5_order_no', '<>', '')->order('id desc')->find();
        if ($existOrder) {
            \support\Log::error('passRecoveryOrder: 取回单已存在V5采购订单，跳过重复下单, goods_recovery_id='
                . $goodsRecovery['id'] . ', v5_order_no=' . $existOrder['v5_order_no']);
            //复用原订单与原采购价，同时把调用方需要的状态补齐，避免取回单停在中间态
            $post = self::buildPurchasePost($goodsRecovery, $existOrder['purchasePrice']);
            $post['v5_order_no'] = $existOrder['v5_order_no'];
            $post['status'] = 1;
            $post['is_process'] = 2;
            return $post;
        }

        if ($purchaseType == self::PURCHASE_TYPE_RESERVE && (float)$purchaseRmb <= 0) {
            //V5无在售库存时没有实时报价，采购价按本地饰品成本估算入库
            $purchaseRmb = self::estimatePurchaseRmb($goodsRecovery);
        }
        $post = self::buildPurchasePost($goodsRecovery, $purchaseRmb);
        //预约采购下单时V5不扣款，仅即时采购需要校验商户余额
        if ($purchaseType == self::PURCHASE_TYPE_NORMAL) {
            self::checkMerchantBalance($purchaseRmb);
        }

        //创建采购V5订单（V5按人民币元报价）
        $orderNo = getOrderNo();
        $order = self::createRecoveryOrder((int)$goodsRecovery['id'], $purchaseRmb, $orderNo, $purchaseType);

        //创建订单记录
        self::saveRecoveryOrderRecord($goodsRecovery, $purchaseRmb, $orderNo, $order, $purchaseType);

        $post['v5_order_no'] = $order['orderNo'];
        $post['status'] = 1;
        $post['is_process'] = 2;
        return $post;
    }

    /**
     * 创建V5采购订单
     * @param int $orderId 取回申请ID
     * @param float|string $price 采购价（人民币元），预约采购不使用该报价
     * @param string $orderNo 商户订单号
     * @param int $purchaseType 采购方式：0=即时采购、1=预约采购
     * @return array V5下单结果
     */
    public static function createRecoveryOrder($orderId, $price, $orderNo, $purchaseType = self::PURCHASE_TYPE_NORMAL)
    {
        try {
            $with = [
                'goods',
                'user',
            ];
            $model = new GoodsRecoveryModel();
            $data = $model->with($with)->find($orderId)->toArray();
            if (empty($data['transaction_url'])) {
                throw new BusinessException(__('创建V5采购订单失败，Steam链接为空'));
            }
            $v5 = new V5Service();
            //预约采购无需报价，由V5到货后按实际成交价结算
            if ($purchaseType == self::PURCHASE_TYPE_RESERVE) {
                $result = $v5->createThirdPartyOrder($orderNo, $data['goods']['market_hash_name'], $data['transaction_url']);
            } else {
                $result = $v5->createOrder($orderNo, $data['goods']['market_hash_name'], $price, $data['transaction_url']);
            }
            //订单号缺失会导致后续轮询无法按 v5_order_no 匹配，一律视为下单失败
            if (empty($result['orderNo'])) {
                throw new BusinessException(__($purchaseType == self::PURCHASE_TYPE_RESERVE
                    ? '创建V5预约采购订单失败，稍后再试' : '创建V5采购订单失败，稍后再试'));
            }
            return $result;
        } catch (\Exception|BusinessException $exception) {
            error_log_out($exception);
            throw $exception;
        }
    }

    /**
     * 组装采购价与取回利润（采购价入参为人民币元，入库为美元）
     * @param array|GoodsRecoveryModel $goodsRecovery 取回申请
     * @param float|string $purchaseRmb 采购价（人民币元）
     * @return array
     */
    protected static function buildPurchasePost($goodsRecovery, $purchaseRmb)
    {
        // 采购价（¥人民币）换算成美元（$）入库，与平台价同币种，取回利润才准确
        $purchaseUsd = GoodsService::rmbToUsd($purchaseRmb);
        return [
            'purchase_price' => $purchaseUsd,
            'profit_amount'  => round(((float)$goodsRecovery['recovery_price'] - (float)$purchaseUsd), 2),
        ];
    }

    /**
     * 落库取回V5订单记录
     * @param array|GoodsRecoveryModel $goodsRecovery 取回申请
     * @param float|string $purchaseRmb 采购价（人民币元）
     * @param string $orderNo 商户订单号
     * @param array $order V5下单返回结果
     * @param int $purchaseType 采购方式：0=即时采购、1=预约采购
     */
    protected static function saveRecoveryOrderRecord($goodsRecovery, $purchaseRmb, $orderNo, $order, $purchaseType)
    {
        //预约采购到货前无实付金额与收货人信息，允许兜底；即时采购保留V5原样字段，缺字段即抛错以暴露接口契约变更
        $isReserve = $purchaseType == self::PURCHASE_TYPE_RESERVE;
        GoodsRecoveryOrder::create([
            'user_id'           => $goodsRecovery['user_id'],
            'goods_recovery_id' => $goodsRecovery['id'],
            'purchasePrice'     => $purchaseRmb,
            'order_no'          => $goodsRecovery['order_no'],
            'order_no2'         => $orderNo,
            'v5_order_no'       => $order['orderNo'],
            'payAmount'         => $isReserve ? ($order['payAmount'] ?? 0) : $order['payAmount'],
            'purchase_type'     => $purchaseType,
            'receiverInfo'      => json_encode([
                'receiverNickname'      => $isReserve ? ($order['receiverNickname'] ?? '') : $order['receiverNickname'],
                'receiverImg'           => $isReserve ? ($order['receiverImg'] ?? '') : $order['receiverImg'],
                'receiverSteamCreateAt' => $isReserve ? ($order['receiverSteamCreateAt'] ?? '') : $order['receiverSteamCreateAt'],
            ]),
        ]);
    }

    /**
     * 预约采购估算采购价（人民币元）
     * 取本地饰品成本价（goods.pay_price，与V5报价同币种），缺失时用平台取回价（美元）换算
     * @param array|GoodsRecoveryModel $goodsRecovery
     * @return string|float
     */
    protected static function estimatePurchaseRmb($goodsRecovery)
    {
        $goodsId = $goodsRecovery['goods']['id'] ?? ($goodsRecovery['goods_id'] ?? 0);
        $payPrice = (float)GoodsModel::where('id', $goodsId)->value('pay_price');
        if ($payPrice > 0) {
            return $payPrice;
        }
        return GoodsService::usdToCny($goodsRecovery['recovery_price']);
    }

    /**
     * 查询(v5)商户账户余额
     * @param $price
     * @return bool
     * @throws \Exception
     */
    public static function checkMerchantBalance($price)
    {
        try {
            $v5 = new V5Service();
            $result = $v5->CheckMerchantBalance();
            if ($result < $price) {
                debugLog('v5', '商户余额不足', '商户余额不足', $result);
                throw new BusinessException(__('商户余额不足'));
            }
            return true;
        } catch (\Exception|BusinessException $exception) {
            error_log_out($exception);
            throw $exception;
        }
    }

    /**
     * 采购方式映射
     * @return array
     */
    public static function getPurchaseTypeMaps()
    {
        return [
            self::PURCHASE_TYPE_NORMAL  => '即时采购',
            self::PURCHASE_TYPE_RESERVE => '预约采购',
        ];
    }

    /**
     * 采购方式文案（历史数据无采购方式时按即时采购展示）
     * @param int $purchaseType
     * @return string
     */
    public static function getPurchaseTypeText($purchaseType)
    {
        $maps = self::getPurchaseTypeMaps();
        $type = (int)$purchaseType;
        return isset($maps[$type]) ? $maps[$type] : $maps[self::PURCHASE_TYPE_NORMAL];
    }
}
