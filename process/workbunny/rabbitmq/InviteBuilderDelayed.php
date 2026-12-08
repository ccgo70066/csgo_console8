<?php

namespace process\workbunny\rabbitmq;


use app\admin\service\SystemDailyNewspaperService;
use app\common\library\Message;
use app\common\service\InviteService;
use app\common\service\TaskService;
use Bunny\Message as BunnyMessage;
use Workbunny\WebmanRabbitMQ\Connection\Channel as MqChannel;
use Workbunny\WebmanRabbitMQ\Connection\ConnectionInterface as MqConnection;
use Workbunny\WebmanRabbitMQ\Constants;


class InviteBuilderDelayed extends BaseQueueBuilder
{

    // 消费回调
    public function handler(BunnyMessage $message, MqChannel $channel, MqConnection $connection): string
    {
        
        try {
            $order = json_decode($message->content, true);
            debugLog('推广分成','推广分成','推广分成',$order,'mysql');
            InviteService::recharge($order['user_id'], $order['amount'],$order['order_no']);
        }catch (\Throwable $e) {
            error_log_out($e);
        } finally {
            return Constants::ACK;
        }
    
    }
}