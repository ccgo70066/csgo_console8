<?php

namespace util;
/**
 * 融云服务
 */
class Shumei
{
    private $access_key = 'vNPm1XCfHz2CWTBzFFJN';
    private $server = 'http://api-img-xjp.fengkongcloud.com/image/v4';//新加坡
    private $response_code = [
        '0'    => '请求失败',
        '1902' => '参数错误',
        '1903' => '服务失败',
        '1911' => '图片下载失败',
    ];

    /**
     * 图片审核
     * @param $file_url   string 文件url
     */
    public function check_image($file_url, $event_id)
    {
        $data = [
            'accessKey' => $this->access_key,
//            'type'      => 'POLITY_EROTIC_VIOLENT_ADVERT_QRCODE_IMGTEXTRISK',
            'type'      => 'EROTIC_VIOLENT',
            'eventId'   => $event_id,
            'appId'     => 'default',
            'data'      => [
                'img'     => $file_url,
                'tokenId' => 'ignore',
            ],
        ];

        return $this->request($data);
    }


    /** 请求服务器API
     * @param $url
     * @param $data
     * @return mixed
     */
    public function request($data)
    {
        $retStr = $this->post($this->server, json_encode($data));
        $res = json_decode($retStr, true);
        if (!isset($res['code']) || $res['code'] <> 1100) {
            $res['msg'] = $this->response_code[$res['code'] ?? 0];
        }
        return $res;
    }

    private function post($url, $data, $headers = [])
    {
        //简单的curl
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);//SSL证书认证
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);//严格认证
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        if (isset($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        $result = curl_exec($ch);
        curl_close($ch);
        return $result;
    }

}