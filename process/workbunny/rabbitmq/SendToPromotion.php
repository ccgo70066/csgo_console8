<?php

declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use app\common\model\user\UserBusiness;
use app\common\service\TaskService;
use Bunny\Message as BunnyMessage;
use Workbunny\WebmanRabbitMQ\Connection\Channel as MqChannel;
use Workbunny\WebmanRabbitMQ\Connection\ConnectionInterface as MqConnection;
use Workbunny\WebmanRabbitMQ\Constants;

// 推送到推广平台做统计
class SendToPromotion extends BaseQueueBuilder
{

    // 消费回调
    public function handler(BunnyMessage $message, MqChannel $channel, MqConnection $connection): string
    {
        $data = json_decode($message->content, true);
        $redis = redis();
        $redis->rPush(
            'queue:' . $data['queue'],
            json_encode($data['param'], JSON_UNESCAPED_UNICODE)
        );

        debugLogMysql('推送数据到队列成功', $message->content);

        return Constants::ACK;
        # Constants::NACK
        # Constants::REQUEUE
    }
}
