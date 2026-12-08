<?php
declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use app\admin\service\AnchorService;
use Bunny\Message as BunnyMessage;
use Workbunny\WebmanRabbitMQ\Connection\Channel as MqChannel;
use Workbunny\WebmanRabbitMQ\Connection\ConnectionInterface as MqConnection;
use Workbunny\WebmanRabbitMQ\Constants;

class AutoAnchorStatisticsBuilderDelayed extends BaseQueueBuilder
{
    // 消费回调
    public function handler(BunnyMessage $message, MqChannel $channel, MqConnection $connection): string
    {
        $data = json_decode($message->content, true);
//        debugLog('AutoAnchorStatisticsBuilderDelayed', $data['anchorId'], '主播统计', $data, 'mysql');

        AnchorService::autoAnchorStatistics($data);

        return Constants::ACK;
        # Constants::NACK
        # Constants::REQUEUE
    }
}
