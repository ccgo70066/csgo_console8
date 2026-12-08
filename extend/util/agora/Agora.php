<?php

namespace util\agora;

use DateTime;
use DateTimeZone;
use fast\Http;

class Agora
{

    //声网
    protected $appID = "";    //在Agora 控制台创建项目时生成的 App ID。
    protected $appCertificate = "";   //你的 App 证书。
    protected $timestamp = null;

    public function __construct()
    {
        if (getenv('app_server') == 'prod') {
            $this->appID = '956848d7472f4cf5bd2d18f3578c2c74';
            $this->appCertificate = '7f8b40333a784aa28d687a3f46b146a6';
        }else {
            $this->appID = 'f0ca065016cf45ccb8b66d4ccd4c6a6c';
            $this->appCertificate = '891df5a0d9064cab8072ea2c7285c526';
        }
    }

    /**
     * 获取进入频道的token
     * @param $channel_id string 频道ID
     * @param $user_id    int 用户
     * @return string
     * @throws \Exception
     */
    public function get_token($channel_id, $user_id)
    {
        $role = RtcTokenBuilder::RolePublisher; //
        $expireTimeInSeconds = 86400;
        $currentTimestamp = (new DateTime("now", new DateTimeZone('UTC')))->getTimestamp();
        $privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;
        $token = RtcTokenBuilder::buildTokenWithUid($this->appID, $this->appCertificate, "$channel_id", $user_id, $role,
            $privilegeExpiredTs);
        return $token;
    }

    /**
     * 踢出
     * @param $quit_uid
     * @param $channel_id
     * @return void
     */
    public function quit_channel($quit_uid, $channel_id)
    {
        try{


        $credentials = $this->appID . ':' . $this->appCertificate;
        $base64Credentials = base64_encode($credentials);
        $arr_header = "Authorization: Basic " . $base64Credentials;


        $param = [
            'appid'           => $this->appID,
            'uid'             => $quit_uid,
            'cname'           => $channel_id,
            'time'            => 0,
            'time_in_seconds' => 0,
            'privileges'      => ['join_channel'],
        ];
        $header = [
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                $arr_header,
            ],
        ];

        $result = Http::post('https://api.agora.io/dev/v1/kicking-rule', $param, $header);
        dump('声网踢出房间',$result);
        }catch (\Throwable $e) {
            error_log_out($e);
        }
    }
}


?>
