<?php

declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use Workbunny\WebmanRabbitMQ\Exceptions\WebmanRabbitMQException;

/**
 * 队列投递入口（3.x）
 *
 * 把「选队列 → 序列化 → 延迟校验 → 带重试投递」收敛成一个调用，
 * 业务侧只需要 `Mq::publish(Queue::OrderSuccess, $payload)`。
 *
 * 投递底层仍复用 app/business.php 的 mq_sync_publish()：那份实现同时兼容
 * 1.x（csgo_console / csgo_pay 同步共用）与 3.x，避免出现两套重试/日志逻辑。
 */
final class Mq
{
    /**
     * @param Queue $queue      队列
     * @param array|string $payload 消息体（数组会按 JSON_UNESCAPED_UNICODE 编码）
     * @param int $delayMs      延迟毫秒数；延迟队列必填，普通队列必须为 0
     * @param array $log        业务日志字段：user_id / action
     * @return bool
     * @throws WebmanRabbitMQException
     */
    public static function publish(Queue $queue, array|string $payload, int $delayMs = 0, array $log = []): bool
    {
        if ($queue->delayed()) {
            if ($delayMs <= 0) {
                throw new WebmanRabbitMQException(
                    sprintf('Queue [%s] is a delayed queue, $delayMs must be greater than 0.', $queue->name())
                );
            }
            $headers = ['x-delay' => $delayMs];
        } else {
            if ($delayMs > 0) {
                throw new WebmanRabbitMQException(
                    sprintf('Queue [%s] is not a delayed queue, $delayMs must be 0.', $queue->name())
                );
            }
            $headers = null;
        }

        $body = is_string($payload) ? $payload : json_encode($payload, JSON_UNESCAPED_UNICODE);

        return mq_sync_publish($queue->builder(), $body, $log, $headers);
    }
}
