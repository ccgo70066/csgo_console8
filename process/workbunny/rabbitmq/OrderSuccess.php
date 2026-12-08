<?php

declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use app\common\model\user\UserBusiness;
use Bunny\Async\Client;
use Bunny\Channel;
use Bunny\Message;
use Workbunny\WebmanRabbitMQ\Constants;
use Workbunny\WebmanRabbitMQ\FastBuilder;

class OrderSuccess extends FastBuilder
{
    // QOS 大小
    protected int $prefetch_size = 0;
    // QOS 数量
    protected int $prefetch_count = 0;
    // QOS 是否全局
    protected bool $is_global = false;
    // 是否延迟队列
    protected bool $delayed = false;

    // 消费回调
    public function handler(Message $message, Channel $channel, Client $client): string
    {
        $data = json_decode($message->content, true);
        UserBusiness::orderSuccess($data['order_no'], $data['trade_no'] ?? '', $data['callback'] ?? true);
        return Constants::ACK;
        # Constants::NACK
        # Constants::REQUEUE
    }
}
