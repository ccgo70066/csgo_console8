<?php
declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use app\admin\service\RollService;
use app\common\ConstDefined\RollConst;
use app\common\model\roll\Roll as RollModel;
use app\common\service\AutoRoomOpen;
use Bunny\Channel as BunnyChannel;
use Bunny\Async\Client as BunnyClient;
use Bunny\Message as BunnyMessage;
use think\facade\Db;
use Workbunny\WebmanRabbitMQ\Constants;
use Workbunny\WebmanRabbitMQ\FastBuilder;

class RollStartBuilderDelayed extends FastBuilder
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
        $roll        = new RollModel();
        $rollService = new RollService();
        Db::name('roll')
            ->where('status', '=', 1)
            ->where('is_show', '=', 1)
            ->where('goods_num', '>', 1)
            ->where('total_value', '>', 0)
            ->where('limit_start_time', '<', datetime())
            ->chunk(100, function ($items) use ($roll, $rollService) {
                $upDataRolls = [];
                foreach ($items as $item) {
                    debugLog('rollStart1112222', $items['id'], 'rollStart','11', 'mysql');
                    $upDataRolls[] = [
                        'id'     => $item['id'],
                        'status' => 2,
                    ];
//
//                        //新增、通知roll房详情
//                        $rollService->socketNoticeRoll($item['id']);
//                        $rollService->socketNotice($item['id']);
                }
                $roll->saveAll($upDataRolls);
            });

        return Constants::ACK;
    }
}
