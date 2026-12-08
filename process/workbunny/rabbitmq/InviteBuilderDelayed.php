<?php

namespace process\workbunny\rabbitmq;


use app\admin\service\SystemDailyNewspaperService;
use app\common\library\Message;
use app\common\service\InviteService;
use app\common\service\TaskService;
use Bunny\Channel as BunnyChannel;
use Bunny\Async\Client as BunnyClient;
use Bunny\Message as BunnyMessage;
use Workbunny\WebmanRabbitMQ\Constants;
use Workbunny\WebmanRabbitMQ\FastBuilder;


class InviteBuilderDelayed extends FastBuilder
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