<?php

namespace util;

use process\workbunny\rabbitmq\ShuMeiCheckBuilder;

use function Workbunny\WebmanRabbitMQ\async_publish;
use function Workbunny\WebmanRabbitMQ\sync_publish;

/**
 * RabbitMQ 工具类
 * @link   https://github.com/workbunny/webman-rabbitmq
 * 配置文件位于config/plugin/workbunny/webman-rabbitmq/app.php
 * 新增Builder需配置到config/plugin/workbunny/webman-rabbitmq/process.php
 */
class RabbitMQ
{
    /**
     * 生产
     * @param $BuilderName
     * @param string $message
     * @param int $sync 是否异步发布:0=异步,1=异步
     * @param int $delay_time 延迟发送毫秒时间,延迟队列才可用,0=不延迟
     * @return bool
     */
    public function publish($builderName, $message, $async = 0, $delay_time = 0)
    {
        if (!is_string($message)) return false;
        switch ($builderName) {
            case 'shumei':
                $builder = ShuMeiCheckBuilder::class;
                break;
            default:
                return false;
        }
        $headers = [];
        if ($delay_time) {
            $headers = [
                'x-delay' => $delay_time, # 延迟毫秒,1秒=1000毫秒
            ];
        }
        if ($async) {
            return async_publish($builder::instance(), $message, $headers); # return bool|PromiseInterface
        } else {
            return sync_publish($builder::instance(), $message, $headers); # return bool

        }
    }

}
