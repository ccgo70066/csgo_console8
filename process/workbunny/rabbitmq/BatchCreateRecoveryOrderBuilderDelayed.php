<?php
declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use app\admin\service\RecoveryPurchaseService;
use Bunny\Message as BunnyMessage;
use Workbunny\WebmanRabbitMQ\Connection\Channel as MqChannel;
use Workbunny\WebmanRabbitMQ\Connection\ConnectionInterface as MqConnection;
use Workbunny\WebmanRabbitMQ\Constants;

class BatchCreateRecoveryOrderBuilderDelayed extends BaseQueueBuilder
{
    // 消费回调
    public function handler(BunnyMessage $message, MqChannel $channel, MqConnection $connection): string
    {
        $data = json_decode($message->content, true);
//        debugLog('SyncGoodsPriceBuilderDelayed', $data['goods_id'], '一键更新平台价格', $data, 'mysql');

        RecoveryPurchaseService::batchCreateRecoveryOrder($data);

        return Constants::ACK;
        # Constants::NACK
        # Constants::REQUEUE
    }
}
