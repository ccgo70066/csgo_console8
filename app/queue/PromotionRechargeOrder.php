<?php

declare(strict_types=1);

namespace app\queue;

use app\common\model\user\UserBusiness;

/**
 * queue:gift_test 队列消费者
 * 上游：其它项目（或 RabbitMQ 桥接）$redis->rPush('queue:gift_test', json_encode($param))
 * 由 process\QueueList 进程 BRPOP 弹出后分派到本类，队列配置见 config/queue.php
 */
class PromotionRechargeOrder implements Consumer
{
    /**
     * @param array $data 生产端报文
     */
    public function consume($data)
    {
        debugLog('promotion_recharge_order', '', '', $data);
        UserBusiness::orderSuccess($data['order_no']);
    }
}
