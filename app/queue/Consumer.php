<?php

declare(strict_types=1);

namespace app\queue;

/**
 * 裸 Redis list 队列（key = config/queue.php 的 prefix + 队列名）消费者接口
 *
 * 与 webman/redis-queue 插件的 Webman\RedisQueue\Consumer 是两套协议：
 * 插件消费者订阅 `{redis-queue}-waiting{队列名}`，本接口消费生产端 rPush 的普通 list。
 */
interface Consumer
{
    /**
     * @param array $data 生产端 json 报文解码后的数组（非 json 的报文不会进入本方法，直接转投失败队列）
     * @return void
     */
    public function consume($data);
}
