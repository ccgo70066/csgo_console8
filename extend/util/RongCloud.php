<?php

namespace util;
/**
 * 融云服务
 */
class RongCloud
{
    private $app_key = 'x18ywvqfxkp4c';
    private $app_secret = 'LkZGUcdpuQX';
    private $server = 'https://api-sg01.ronghub.com';//新加坡
    private $user_prefix = '';
    private $response_code = [
        '0'    => '请求失败',
        '1002' => '参数错误',
        '1008' => '调用频率超限',
    ];

    /*---------------------用户---------------------------*/
    /**注册IM用户
     * @param $user_id   string user_id
     * @param $nickname string  昵称
     * @param $avatar string  头像
     *
     */
    public function create_user($user_id, $nickname, $avatar = '')
    {
        $url = "/user/getToken.json";
        $data = ['userId' => $this->user_prefix . $user_id, 'name' => $nickname, 'portraitUri' => $avatar];

        return $this->im($url, $data);
    }

    /**更新IM用户信息
     * @param $user_id   string user_id
     * @param $nickname string  昵称
     * @param $avatar string  头像
     *
     */
    public function update_user($user_id, $nickname, $avatar = '')
    {
        $url = "/user/refresh.json";
        $data = ['userId' => $this->user_prefix . $user_id, 'name' => $nickname, 'portraitUri' => $avatar];

        return $this->im($url, $data);
    }

    /*---------------------消息-------------------------------*/
    /** 发送消息
     * @param $from //发送人id
     * @param $to //接受者id
     * @param $data string|array 消息内容
     * @param int $isIncludeSender 该消息是否对发送人可见，机器人=0
     * @return mixed
     */
    public function send_user_message($user_id, $to_user_id, $data,$isIncludeSender = 1)
    {
        if (!is_array($data)) {
            $data = json_decode($data, true);
        }
        $url = "/message/private/publish.json";
        $imData = [
            "fromUserId"      => $this->user_prefix . $user_id,
            "toUserId"        => $this->user_prefix . $to_user_id,
            "objectName"      => 'RC:TxtMsg',
            'isIncludeSender' => $isIncludeSender,
            'verifyBlacklist' => 1,
            "content"         => json_encode(['content' => $data])
        ];

        return $this->im($url, $imData);
    }


    /** 请求云信服务器API
     * @param $url
     * @param $data
     * @return mixed
     */
    public function im($url, $data)
    {
        $Nonce = 'Nonce' . mt_rand(10000, 99999);
        $time = time() * 1000;
        $header = array();
        array_push($header, "App-Key: " . $this->app_key);
        array_push($header, "Nonce: " . $Nonce);
        array_push($header, "Timestamp: " . $time);
        array_push($header, "Signature: " . sha1($this->app_secret . $Nonce . $time));
        array_push($header, "Content-Type: application/x-www-form-urlencoded;charset=utf-8");

        $retStr = $this->post($this->server . $url, $this->toUrlParams($data, [], true), $header);
        $res = json_decode($retStr, true);
        if (!isset($res['code']) || $res['code'] <> 200) {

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


    private function toUrlParams($values, $exclude = [], $urlEnc = false/*url encode*/, $ridEpt = true/*去除val为空的*/)
    {
        ksort($values);

        $buff = "";
        foreach ($values as $k => $v) {
            if (!in_array($k, $exclude) && (!$ridEpt || $v != "") && !is_array($v)) {
                $v = $urlEnc ? urlencode($v) : $v;
                $buff .= $k . "=" . $v . "&";
            }
        }
        $buff = trim($buff, "&");
        return $buff;
    }
}