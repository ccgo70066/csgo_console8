<?php
declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use app\common\ConstDefined\RollConst;
use app\common\service\AutoRoomOpen;
use Bunny\Channel as BunnyChannel;
use Bunny\Async\Client as BunnyClient;
use Bunny\Message as BunnyMessage;
use think\facade\Db;
use Workbunny\WebmanRabbitMQ\Constants;
use Workbunny\WebmanRabbitMQ\FastBuilder;

class AutoOpenBuilderDelayed extends FastBuilder
{
    // QOS 大小
    protected int $prefetch_size = 0;
    // QOS 数量
    protected int $prefetch_count = 0;
    // QOS 是否全局
    protected bool $is_global = false;
    // 是否延迟队列
    protected bool $delayed = true;
    // 消费回调
    public function handler(BunnyMessage $message, BunnyChannel $channel, BunnyClient $client): string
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
