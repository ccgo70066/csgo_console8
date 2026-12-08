<?php

namespace app\admin\service;

use app\common\library\Message;
use GatewayClient\Gateway;
use think\facade\Db;

class SystemService
{
    private $error = '';

    public function __construct()
    {
        gateway_init();
    }
    public function setError($msg)
    {
        $this->error = $msg;
    }

    public function getError()
    {
        return $this->error;
    }


    public static function sendSocketNotice($data)
    {
    }

}
