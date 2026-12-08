<?php
/**
 * 裸 Redis list 队列消费配置（由 process\QueueList 进程读取）
 *
 * 生产端（其它项目，以及 process\workbunny\rabbitmq\SendToPromotion）投递方式：
 *   $redis->rPush('queue:' . $name, json_encode($param, JSON_UNESCAPED_UNICODE));
 * 消费端用 BRPOP 按 FIFO 弹出，报文 json_decode 后分派给 queues 里配置的消费者类。
 *
 * 注意：这里读的是普通 list key（prefix + 队列名），与 webman/redis-queue 插件协议
 * key `{redis-queue}-waiting{队列名}` 不是同一套，插件消费者（app/queue/redis/）读不到本队列。
 */

return [
    // key 前缀，完整 key = prefix . 队列名，需与生产端保持一致
    'prefix' => 'queue:',

    // BRPOP 阻塞秒数，同时作为定时器间隔；即消息最大滞留延迟 ≈ 本值
    'timeout' => 1,

    // 单个消费周期最多处理的消息条数，用于把积压一次性取完，避免受定时器间隔限制
    'batch' => 200,

    // 消费失败（报文非 json、消费者抛异常）时把原始报文转投到 key = 队列key + failed_suffix，便于人工重放
    'failed_suffix' => ':failed',

    // 队列名 => 消费者类，类须实现 app\queue\Consumer 接口
    'queues' => [
        'promotion_recharge_order' => app\queue\PromotionRechargeOrder::class,
    ],
];
