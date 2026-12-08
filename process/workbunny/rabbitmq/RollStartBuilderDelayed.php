<?php
declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use app\admin\service\RollService;
use app\common\ConstDefined\RollConst;
use app\common\model\roll\Roll as RollModel;
use app\common\service\AutoRoomOpen;
use think\facade\Db;
use Bunny\Message as BunnyMessage;
use Workbunny\WebmanRabbitMQ\Connection\Channel as MqChannel;
use Workbunny\WebmanRabbitMQ\Connection\ConnectionInterface as MqConnection;
use Workbunny\WebmanRabbitMQ\Constants;

class RollStartBuilderDelayed extends BaseQueueBuilder
{
    // 消费回调
    public function handler(BunnyMessage $message, MqChannel $channel, MqConnection $connection): string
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
