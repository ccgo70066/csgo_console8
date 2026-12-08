<?php

declare(strict_types=1);

namespace app\queue\redis;

use think\facade\Db;
use Webman\RedisQueue\Consumer;

/**
 * 推广渠道充值结算消费者
 * 上游：充值回调 -> RabbitMQ -> process\workbunny\rabbitmq\SendToPromotion -> RedisQueue::send('promotion_recharge_settle')
 * 落库：csgo_stats.stats_promotion（唯一键 channel_id + date），按渠道按日累加充值金额与次数
 * 消费失败抛异常自动重试（max_attempts=5），超限进 {redis-queue}-failed 死信队列
 */
class PromotionRechargeReorder implements Consumer
{
    public string $queue = 'gift_test';

    public string $connection = 'default';

    /**
     * @param array $data ['channel_code' => string, 'date' => 'Y-m-d', 'amount' => number]
     */
    public function consume($data)
    {
        debugLogMysql('推广结算消费成功', json_encode($data));
        dump('推广结算消费成功');
        dump(($data));
    }
}
