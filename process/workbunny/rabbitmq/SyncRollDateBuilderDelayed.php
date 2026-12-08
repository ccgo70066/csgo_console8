<?php
declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use app\admin\service\RollService;
use Bunny\Message as BunnyMessage;
use Workbunny\WebmanRabbitMQ\Connection\Channel as MqChannel;
use Workbunny\WebmanRabbitMQ\Connection\ConnectionInterface as MqConnection;
use Workbunny\WebmanRabbitMQ\Constants;

class SyncRollDateBuilderDelayed extends BaseQueueBuilder
{
    // 消费回调
    public function handler(BunnyMessage $message, MqChannel $channel, MqConnection $connection): string
    {
        $data = json_decode($message->content, true);
//        debugLog('SyncRollDateBuilderDelayed', $data['id'], '更新roll房信息（总价值、饰品数量）', $data, 'mysql');

        RollService::syncRollDate($data);

        return Constants::ACK;
        # Constants::NACK
        # Constants::REQUEUE
    }
}
