<?php
declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use app\admin\service\AnchorService;
use Bunny\Channel as BunnyChannel;
use Bunny\Async\Client as BunnyClient;
use Bunny\Message as BunnyMessage;
use Workbunny\WebmanRabbitMQ\Constants;
use Workbunny\WebmanRabbitMQ\FastBuilder;

class AutoAnchorStatisticsBuilderDelayed extends FastBuilder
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
        $data = json_decode($message->content, true);
//        debugLog('AutoAnchorStatisticsBuilderDelayed', $data['anchorId'], '主播统计', $data, 'mysql');

        AnchorService::autoAnchorStatistics($data);

        return Constants::ACK;
        # Constants::NACK
        # Constants::REQUEUE
    }
}
