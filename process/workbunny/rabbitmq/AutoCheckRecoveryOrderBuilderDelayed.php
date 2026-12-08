<?php

declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use app\admin\service\RecoveryPurchaseService;
use app\common\model\goods\GoodsRecovery as GoodsRecoveryModel;
use Bunny\Async\Client as BunnyClient;
use Bunny\Channel as BunnyChannel;
use Bunny\Message as BunnyMessage;
use Workbunny\WebmanRabbitMQ\Constants;
use Workbunny\WebmanRabbitMQ\FastBuilder;

// 饰品提取免审核:api项目仅负责投递,由后台(console)本消费类执行自动审核
// 审核通过流程统一复用 RecoveryPurchaseService::batchCreateRecoveryOrder,避免多处口径分叉
class AutoCheckRecoveryOrderBuilderDelayed extends FastBuilder
{
    // QOS 大小
    protected int $prefetch_size = 0;
    // QOS 数量
    protected int $prefetch_count = 0;
    // QOS 是否全局
    protected bool $is_global = false;
    // 是否延迟队列
    protected bool $delayed = true;

    // 消费回调:逐单状态复核后走批量自动审核流程(查价/余额校验/V5下单/落库均由服务层完成)
    public function handler(BunnyMessage $message, BunnyChannel $channel, BunnyClient $client): string
    {
        $data = json_decode($message->content, true);
        debugLogMysql('auto_check_recovery', $data);
        //dump($data);
        //return Constants::ACK;
        $orderNos = $data['order_no'] ?? [];
        if (empty($orderNos) || !is_array($orderNos)) {
            return Constants::ACK;
        }

        $model = new GoodsRecoveryModel();
        try {
            foreach ($orderNos as $orderNo) {
                $goodsRecovery = $model->where('order_no', $orderNo)->where('auto', 1)->find();
                // 状态复核:仅待审核且未处理完成的单继续,重复投递/已人工审核(is_process=2)/已拒绝的直接跳过
                if (empty($goodsRecovery)
                    || $goodsRecovery['status'] <> 0
                    || $goodsRecovery['is_process'] == 2) {
                    continue;
                }

                // 复用服务层：含价格查询、无在售库存转预约采购、亏损校验(亏损置 is_process=3)、商户余额校验、
                // V5采购单创建、订单记录落库、带 where 条件的 goods_recovery 更新；
                // 异常仅记录日志且不写 is_process=2 终态，便于人工或后续重试介入
                RecoveryPurchaseService::batchCreateRecoveryOrder(['id' => $goodsRecovery['id']]);
            }
        } catch (\Exception $exception) {
            error_log_out($exception);
            debugLogMysql('auto_check_recovery', $exception->getMessage(), $exception->getTrace());
        }
        return Constants::ACK;
        # Constants::NACK
        # Constants::REQUEUE
    }
}
