<?php

namespace app\common\service;

use DateTime;
use DateTimeZone;
use fast\Http;
use support\exception\BusinessException;

/**
 * @link https://www.v5back.com/api-docs
 *
 * https://deliver.v5back.com/
 * 17673424801 As@889900
 *
 * @callbackUrl  https://gift.giftskinru.net/admin/callback/v5
 *
 */
class V5Service
{
    private $api_url = 'https://v1.v5back.com';
    private $api_key = 'MKeb034c1583174b2ea97adfc3e3c8d775';

    private $publicKey = '-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAutXTUcc9XhjB12vOFxol
Ny8+FK7p8HEEpextf2aK8T0VzqqgrPdB2MXuVu+waGUXx89uIVep1KYFsMUm6DaR
d5hYXjrC1/l8UQkGvC2NnttoT2pNpBO5QgBiNSoMmbDh/BxlFF6BFafaDrTBbX5d
YJSkvCVoXG1M60rvwfpzfvK3B3RYt0eDZcP2SJ4qzPw6cH6IdjwlULrd/gM0M1Au
LxIu9e4rMmv65i/48HYzLn55mAXVvPrAnvze1OEDLm/WQigY8xOlKIiyTw85kv48
CPsdnBkko8XwsGtOl5cKSBitrGc0y1/oFAPP9/WbL82rNTL0LBnZGmNWdLGhnY2F
MQIDAQAB
-----END PUBLIC KEY-----';
    private $private_key = '-----BEGIN PRIVATE KEY-----
MIIEvQIBADANBgkqhkiG9w0BAQEFAASCBKcwggSjAgEAAoIBAQC61dNRxz1eGMHX
a84XGiU3Lz4UrunwcQSl7G1/ZorxPRXOqqCs90HYxe5W77BoZRfHz24hV6nUpgWw
xSboNpF3mFheOsLX+XxRCQa8LY2e22hPak2kE7lCAGI1KgyZsOH8HGUUXoEVp9oO
tMFtfl1glKS8JWhcbUzrSu/B+nN+8rcHdFi3R4Nlw/ZInirM/Dpwfoh2PCVQut3+
AzQzUC4vEi717isya/rmL/jwdjMufnmYBdW8+sCe/N7U4QMub9ZCKBjzE6UoiLJP
DzmS/jwI+x2cGSSjxfCwa06XlwpIGK2sZzTLX+gUA8/39Zsvzas1MvQsGdkaY1Z0
saGdjYUxAgMBAAECggEADkIqRefwKYG3LWMHT+EJbQw4byioJtbhNW51Ls9bFC0G
wIZqC7k097+nQFA7hMQOTAvrCjVf+yAOeB6bqQYdFOT1/X77hrL+B0sqjermD3UM
IV9p/Hca4MwZspf6bTJAFNbv6d2KeWYdcJjf2CTYKHo/ljI+pCsdPymxYXrlHI90
3O2yvZod5R+uDOnXwL/9N9CGbg4TYMGYzSrJa79lX2g2KAVr/nh4S4aRWLYqUY2d
tcyxaqPQMHMf/yMVs3YDFBC2q0caffmABl/Qc616yw34MrFauvxWNQcPMoCvOB96
lWYSHMmsdsxHXTwCkmQZ/vRlC9GBPMvtcmzkApaeTwKBgQDv//uvE7I2pDkyA3KC
Gog3JsmPSEzqYIN5+6bccGpVX/YO5SHcnmPGo9mmrSS2TXoJJfeGrB5w4hEYJ1ok
LsPdHHepowuoHNiADsmpgFfoBs236TbaGlUmwh8E+8+llTtAhT1vLWeeooICrCac
uSOWRoM+eWsF4P5sSB0QQtV6GwKBgQDHSn6XZuKw8Aoa68gy3YM97hLvlAWgf03o
sSBMeSz8xryjFh4Fv31aKV25XDGFfg4gEHox7LzxrDf+Jglzj0+Bk3CR6fR/t0+P
SRv78eUiGgqhRPZVeRVqEacnhDBWC01HpBJHEf2l/JbA9b9+tjOEsPAMfwj1WVMx
QGWpDc6yowKBgQDRHxseHapuxD/2HVzckuPYMpr0l4o1u200kBt//xAYXipYJj2Q
MA8+mazf+ASCORY5/HQnS7imocVFZ5y65GjUNKbsEF7q2F+pjbkYUfXG/o6oTrT1
7HX/9Kv0urnfTR45BSBXzJd6eZ2RWJG4g/XHTp+zgzbHA5qNnXR9o87BuwKBgGIZ
ZV8ZohT+07qUvaNsLqJZgrCz6GEsySj1p7R9IYv8N/b/eB/UNtwe6KfJngbcGg/m
jH/uzMMZxyYviw97R+O8s/jfdR85GMyrbD8Ev4md0AW6cJd6VvQzZFirVS/FuHC/
bs/VJ0qBn6O0VGMHRSzX/BHqpno/Uhg4XtJsnYaJAoGALHBGhsD62Qhee7pZ4sva
kf+BkuLszZgWpBHWCYAKE5udZDp+GI/6szCdwxHTDFJ7hbgsK/kEVtzlwDCHKmQe
qjmz4RJWNfLO72JyfHCWYHwQBAQeKjHpccWGBpusaielr5qSz5XskcPERhIX92BS
oI9/bnGLe4vwMcFdBBJrcr8=
-----END PRIVATE KEY-----';

    private $mch_public_key = '-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAp9d8h84PumljbP9UB057
NReFKJulSRTsQwPv+mdT70RsAFirmuHaUZdPR9Xb0L5rUegy0vskBtnQbHoaz9au
N/U9Sz5kISbPQRVfM5chgckvIQrk2UiX3hk/PM972HpCRePtqUJzkmTXcpcCdW/K
Pb5yunBdqR+vuHJLyvIQrzAVk3QwGJ7GyJC8MSVGuYIV3cvFGphxTG55hIQ17Olx
uO8VL6fc6t/F7jlZRrbgr2npaZGZWux5g5Bqar3qkNKjMBMZKG8qcG18ZGn3B4BR
4ShkqSv5PvWoe2ZOZcqlEv9K8tuZK+DAFxZPnrBjyS4ARIkKSkTgiL0qplOHFm9J
LwIDAQAB
-----END PUBLIC KEY-----';

    /** 查询商户余额 */
    public function checkMerchantBalance()
    {
        $result = $this->request('/open/api/checkMerchantBalance', []);
        return $result['availableBalance'] ?? 0;
    }

    /** 校验交易链接 */
    public function checkTradeUrl(string $url)
    {
        //"{"code":0,"msg":"success","data":{"valid":true,"steamId":"76561198796568490","steamNickname":"","inventoryPublic":false}}"
        //"{"code":0,"msg":"success","data":{"valid":false,"steamId":"76561198796568490","steamNickname":"","inventoryPublic":false}}"
        $result = $this->request('/open/api/checkTradeUrl', ['tradeUrl' => $url]);
        return $result['valid'] ?? false;
    }

    /** 按模板名采购 */
    public function createOrder($order_no, $market_hash_name, $price, $steam_url)
    {
        if (getenv('app_server') != 'prod') return null;
        return $this->request('/open/api/createOrderByMarketHashNameV2', [
            'merchantOrderNo' => $order_no,
            'marketHashName'  => $market_hash_name,
            'purchasePrice'   => $price,
            'tradeUrl'        => $steam_url,
        ]);
    }

    /** 预约采购 */
    public function createThirdPartyOrder($order_no, $market_hash_name, $steam_url)
    {
        if (getenv('app_server') != 'prod') return null;
        return $this->request('/open/api/createThirdPartyOrder', [
            'merchantOrderNo' => $order_no,
            'marketHashName'  => $market_hash_name,
            'tradeUrl'        => $steam_url,
        ]);
    }

    /** 查询单笔订单状态 */
    public function queryOrder($order_no)
    {
        return $this->request('/open/api/queryOrderStatus', ['merchantOrderNo' => $order_no]);
    }

    /**
     * 取消订单
     * 限制：仅 orderStatus = 1（待发货）可取消。取消后退款至商户可用余额，商品重新上架。
     */
    public function cancelOrder($v5_order_no)
    {
        return $this->request('/open/api/cancelOrder', ['orderNo' => $v5_order_no]);
    }

    /** 分页查询饰品目录 */
    public function getItemList()
    {
        return $this->request('/open/api/getItemList', ['keyword' => '',]);
    }

    /** 分页查询饰品池基础数据 */
    public function getItemPoolBasicData($page = 1, $size = 500)
    {
        return $this->request('/open/api/getItemPoolBasicData', ['pageNum' => $page, 'pageSize' => $size]);
    }

    /** 批量查询在售汇总 */
    public function queryOnSaleInfo($market_hash_name)
    {
        //$market_hash_name = '[' . implode(',', $market_hash_name) . ']';
        //$market_hash_name = json_encode($market_hash_name);
        //$market_hash_name = $this->java_string_array_object_to_string($market_hash_name);
        $result = $this->request('/open/api/queryOnSaleInfo', ['marketHashNames' => $market_hash_name]);
        return $result;
    }

    /** 分页查询在售明细 */
    public function queryOnSaleItems($market_hash_name)
    {
        $result = $this->request('/open/api/queryOnSaleItems', ['marketHashName' => $market_hash_name]);
        return $result;
    }

    /** 查询可回收库存 */
    public function queryRecycleInventory($tradeUrl)
    {
        return $this->request('/open/api/queryRecycleInventory', ['tradeUrl' => $tradeUrl]);
    }

    /** 发起库存回收 */
    public function createRecycleOrder($merchantOrderNo, $tradeUrl, $assetIds)
    {
        return $this->request('/open/api/createRecycleOrder', [
            'merchantOrderNo' => $merchantOrderNo,
            'tradeUrl'        => $tradeUrl,
            'assetIds'        => $assetIds,
        ]);
    }

    /** 查询库存回收单 */
    public function queryRecycleOrder($merchantOrderNo)
    {
        return $this->request('/open/api/queryRecycleOrder', ['merchantOrderNo' => $merchantOrderNo,]);
    }


    private function request(string $url, array $params)
    {
        $now = new DateTime('now', new DateTimeZone('+08:00'));
        $params['merchantKey'] = $this->api_key;
        $params['timestamp'] = $now->format('Y-m-d H:i:s');

        $params['sign'] = $this->sign($params);

        // 不能用 Http::post：curl 失败时它返回空串并吞掉错误信息，json_decode 得到 null 后取 $result['code'] 会报错
        $response = Http::sendRequest(
            $this->api_url . $url,
            json_encode($params),
            'POST',
            [CURLOPT_HTTPHEADER => ['Content-Type: application/json']]
        );
        if (empty($response['ret'])) {
            throw new BusinessException('V5接口请求失败(' . $url . ')：' . ($response['msg'] ?? '未知网络错误'));
        }

        $result = json_decode($response['msg'], true);
        if (!is_array($result) || !array_key_exists('code', $result)) {
            throw new BusinessException('V5接口响应异常(' . $url . ')：' . mb_substr((string)$response['msg'], 0, 200));
        }
        if ($result['code'] != 0) {
            throw new BusinessException($result['msg'] ?? 'V5接口返回错误');
        }
        return $result['data'] ?? null;
    }

    private function sign(array $data)
    {
        ksort($data);
        $str = '';
        foreach ($data as $key => $value) {
            if ($key == 'sign' || !$value) continue;
            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            }
            $str .= $key . $value;
        }

        openssl_sign($str, $signature, $this->private_key, OPENSSL_ALGO_SHA256);
        return base64_encode($signature);
    }

    /**
     * 回调验签：V5 使用商户私钥对通知签名，用商户公钥（mch_public_key）验证
     * 拼接规则与 sign() 相同：按 key 升序，排除 sign 与空值，key.value 直接拼接
     */
    public function verifySign(array $data)
    {
        if (empty($data['sign'])) {
            return false;
        }
        $sign = $data['sign'];
        unset($data['sign']);
        ksort($data);
        $str = '';
        foreach ($data as $key => $value) {
            if ($value === '' || $value === null || $value === false) continue;
            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            }
            $str .= $key . $value;
        }
        return openssl_verify($str, base64_decode($sign), $this->mch_public_key, OPENSSL_ALGO_SHA256) === 1;
    }

}
