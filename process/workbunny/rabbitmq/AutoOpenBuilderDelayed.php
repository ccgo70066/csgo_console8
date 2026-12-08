<?php
declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use app\common\ConstDefined\RollConst;
use app\common\service\AutoRoomOpen;
use think\facade\Db;
use Bunny\Message as BunnyMessage;
use Workbunny\WebmanRabbitMQ\Connection\Channel as MqChannel;
use Workbunny\WebmanRabbitMQ\Connection\ConnectionInterface as MqConnection;
use Workbunny\WebmanRabbitMQ\Constants;

class AutoOpenBuilderDelayed extends BaseQueueBuilder
{
    // 消费回调
    public function handler(BunnyMessage $message, MqChannel $channel, MqConnection $connection): string
    {
        $start = time();
//        var_dump($message->content);
        $data = json_decode($message->content, true);
        $status = Db::name('roll')->where('id',$data['roll_id'])->value('status');
        debugLog('AutoRoomOpenBuilderDelayed', 'roll房自动开奖', '进入roll房自动开奖前的动作'.$status, $data, 'mysql');
        if ($status == RollConst::ROLL_STATUS_RUNNING || $status == RollConst::ROLL_STATUS_LOTTERY){
            AutoRoomOpen::autoOpen($data);
        }

        return Constants::ACK;
        # Constants::NACK
        # Constants::REQUEUE
    }
}
