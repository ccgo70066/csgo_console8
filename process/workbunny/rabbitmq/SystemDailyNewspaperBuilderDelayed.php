<?php
declare(strict_types=1);

namespace process\workbunny\rabbitmq;


use app\admin\service\SystemDailyNewspaperService;
use app\common\service\TaskService;
use Bunny\Message as BunnyMessage;
use Workbunny\WebmanRabbitMQ\Connection\Channel as MqChannel;
use Workbunny\WebmanRabbitMQ\Connection\ConnectionInterface as MqConnection;
use Workbunny\WebmanRabbitMQ\Constants;


class SystemDailyNewspaperBuilderDelayed extends BaseQueueBuilder
{

    // 消费回调
    public function handler(BunnyMessage $message, MqChannel $channel, MqConnection $connection): string
    {
        // TODO 消费需要的回调逻辑
        $data = json_decode($message->content, true);
        SystemDailyNewspaperService::entrance($data);

        return Constants::ACK;
        # Constants::NACK
        # Constants::REQUEUE
    }
}