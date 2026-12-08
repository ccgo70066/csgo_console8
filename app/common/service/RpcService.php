<?php

namespace app\common\service;

use app\ApiController;
use fast\Http;
use fast\Random;

class RpcService
{
    private $url = 'https://v2.v5item.com';
    private $box_url = 'http://139.224.198.127:8081';

    private $second = 777600;
    private $account = 18873857505;
    private $password = 'lmc120309!!';
    private $apikey = '55b8c39ed3c24fc7a90780cc99cbd0ff';
    const TOKEN = 'tradeToken';
    const PAGE_NUM = 20;
    private $token = '';

    /**
     * @params $tradeUrl string steam交易URl
     * @params $order_no string 订单编号
     * @params $marketHashName string 商品名称
     * @params $purchasePrice float steam交易URl
     * @return mixed|string
     */
    public function CreateOrder($params)
    {
        //open/api/createOrderByMarketHashName  采购订单。
        //        /open/api/cancelOrder                 取消采购订单
        //        /open/api/queryOrderDetailInfo        查询采购订单详细信息
        //        /open/api/checkTradeUrl               通过交易链接获取账户交易状态
        //        /open/api/queryBatchOrderStatus       批量查询采购订单当前状态

        //        $order_no = date('Ymdhis') . substr((string)(microtime(true) * 10000), -4) . Random::numeric(2);
        if (empty($this->token)) {
            $this->token = $this->getMerchantInfo();
        }
//        debugLog('createRecoveryOrder', '创建V5采购订单-time1:' . time(), '创建V5采购订单-返回参数00', [], 'mysql');
        $url = '/open/api/createOrderByMarketHashNameV2';
        $tradeUrl = $params['tradeUrl'];
        $order_no = $params['order_no'];
        $marketHashName = $params['marketHashName'];
        $purchasePrice = $params['purchasePrice'];
        $datetime = datetime();
        $post = [
            'tradeUrl' => $tradeUrl,
            'merchantOrderNo' => $order_no,
            'marketHashName' => $marketHashName,
            'purchasePrice' => $purchasePrice,
            'merchantKey' => $this->apikey,
            'timestamp' => $datetime
        ];
        $post['sign'] = $this->getSign($post);
        $result = Http::post(
            $this->url . $url,
            json_encode($post),
            [CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization:' . $this->token]]
        );
//        debugLog('createRecoveryOrder', '创建V5采购订单-time2:' . time(), '创建V5采购订单-返回参数0', json_decode($result, true), 'mysql');

        return $result;
    }


    public function getMerchantInfo()
    {
        $url_sub = '/open/api/queryMerchantInfoV2';
        $datetime = datetime();
        $post = ['account' => (string)$this->account, 'merchantKey' => $this->apikey, 'timestamp' => $datetime];
        $post['sign'] = $this->getSign($post);

        $result = Http::post(
            $this->url . $url_sub,
            json_encode($post),
            [CURLOPT_HTTPHEADER => ['Content-Type: application/json',]]
        );

        $result = json_decode($result, true);
//        cache('tradeToken', $result['data']['tradeToken'], $this->second);
        return $result['data']['tradeToken'];
    }

    /**
     * 返回第三方交易连接状态
     */
    public function checkTradeUrl($steam_url)
    {
        if (empty($this->token)) {
            $this->token = $this->getMerchantInfo();
        }
        //        0-正常 1-格式错误 2-交易链接已过期 3-库存未公开 4-交易权限已被封禁 5-查询超时，请稍后再试

        //        $steam_url = 'https://steamcommunity.com/tradeoffer/new/?partner=836302762&token=UXu_6j2R';
        //        $steam_url = 'https://steamcommunity.com/tradeoffer/new/?partner=836302762&token=UXu_6j2R';
        $post['tradeUrl'] = $steam_url;
        $post['merchantKey'] = $this->apikey;

        $result = Http::post(
            $this->url . '/open/api/checkTradeUrl',
            json_encode($post),
            [CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization:' . $this->token]]
        );
        //        $result = json_decode($result,true);
        return $result;
    }

    public function cancelOrder()
    {
        $v5_order_no = input('v5_order_no');
        $merchantOrderNo = input('order_no');
        $url = '/open/api/cancelOrder';
        $datetime = datetime();
        $post = ['orderNo' => $v5_order_no, 'merchantOrderNo' => $merchantOrderNo, 'merchantKey' => $this->apikey, 'timestamp' => $datetime];
        $result = Http::post(
            $this->url . $url,
            json_encode($post),
            [
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization:' . $this->token]
            ]
        );

        return $result;
    }

    public function queryBatchOrderStatus()
    {
        $url = '/open/api/queryBatchOrderStatus';
        $merchantOrderNoList = input('order_no');
        $orderNoList = input('v5_order_no');
        $post = ['orderNoList' => $orderNoList, 'merchantOrderNoList' => $merchantOrderNoList, 'merchantKey' => $this->apikey];
        $result = Http::post(
            $this->url . $url,
            json_encode($post),
            [
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization:' . $this->token]
            ]
        );


        return $result;
    }

    public function queryOrderDetailInfo()
    {
        $url = '/open/api/queryOrderDetailInfo';
        $v5_order_no = input('v5_order_no');
        $merchantOrderNo = input('order_no');
        $post = ['orderNo' => $v5_order_no, 'merchantOrderNo' => $merchantOrderNo, 'merchantKey' => $this->apikey];
        $result = Http::post(
            $this->url . $url,
            json_encode($post),
            [
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization:' . $this->token]
            ]
        );

        return $result;
    }

    /*
     * 查询商户账户余额
     */
    public function checkMerchantBalance()
    {
        if (empty($this->token)) {
            $this->token = $this->getMerchantInfo();
        }
        $url = '/open/api/checkMerchantBalance';
        $post = ['merchantKey' => $this->apikey];
        $result = Http::post(
            $this->url . $url,
            json_encode($post),
            [
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization:' . $this->token]
            ]
        );

        return $result;
    }

    /*
     * 查询采购订单当前状态
     */
    public function queryOrderStatus($v5_order_no, $order_no)
    {
        if (empty($this->token)) {
            $this->token = $this->getMerchantInfo();
        }
        $url = '/open/api/queryOrderStatus';
        $merchantOrderNo = $order_no;
        $datetime = datetime();
        $post = ['orderNo' => $v5_order_no, 'merchantOrderNo' => $merchantOrderNo, 'merchantKey' => $this->apikey, 'timestamp' => $datetime];
        $post['sign'] = $this->getSign($post);
        $result = Http::post(
            $this->url . $url,
            json_encode($post),
            [
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization:' . $this->token]
            ]
        );
        return $result;
    }


    /**
     * 拼接签名字符串
     * @param array $params
     * @param array $private
     * @return string
     */
    public function getSign($params)
    {
        ksort($params);
        $signStr = "";
        foreach ($params as $k => $v) {
            if (!empty(trim($v)) && $k != 'sign') {
                $signStr .= "$k" . "$v";
            }
        }

        $privateKey = file_get_contents('./public/pem/rsa-v5.txt');
        $privateKey = "-----BEGIN RSA PRIVATE KEY-----\n" .
            wordwrap($privateKey, 64, "\n", true) .
            "\n-----END RSA PRIVATE KEY-----";
        // 3. 生成签名（自动使用 SHA256）
        $privateKey = openssl_pkey_get_private($privateKey);
        openssl_sign($signStr, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        // 4. Base64 编码签名
        $base64Signature = base64_encode($signature);
        return $base64Signature;
    }


    public function getItemBase($marketHashName)
    {
        //$marketHashName = request()->post('marketHashName', []);
        $marketHashName = !is_array($marketHashName) ? json_decode($marketHashName, true) : $marketHashName;
        $url_sub = '/open/api/queryOnSaleInfo';
        if (empty($this->token)) {
            $this->token = $this->getMerchantInfo();
        }
        $post = ['templateHashNameList' => $marketHashName, 'merchantKey' => $this->apikey];

        $result = Http::post(
            $this->url . $url_sub,
            json_encode($post),
            [CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization:' . $this->token]]
        );
        //$result = json_decode($result,true);
        return $result;
    }

}
