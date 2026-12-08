<?php

declare(strict_types=1);

if (1 != getenv('rabbitmq_switch')) {
    return [];
}

return [
    'AutoAnchorDayStatistics'  => [
        'handler' => \process\workbunny\rabbitmq\AutoAnchorDayStatisticsBuilderDelayed::class,
        'count'   => 1
    ],
    'AutoAnchorStatistics'     => [
        'handler' => \process\workbunny\rabbitmq\AutoAnchorStatisticsBuilderDelayed::class,
        'count'   => 1
    ],
    'AutoCheckRecoveryOrder'   => [
        'handler' => \process\workbunny\rabbitmq\AutoCheckRecoveryOrderBuilderDelayed::class,
        'count'   => 1
    ],
    'AutoOpen'                 => [
        'handler' => \process\workbunny\rabbitmq\AutoOpenBuilderDelayed::class,
        'count'   => 1
    ],
    // 进程名沿用 1.x 的 batchCreateRecoveryOrder（仅进程标识）；
    // 队列名由类名决定，仍为 process.workbunny.rabbitmq.BatchCreateRecoveryOrderBuilderDelayed
    'batchCreateRecoveryOrder' => [
        'handler' => \process\workbunny\rabbitmq\BatchCreateRecoveryOrderBuilderDelayed::class,
        'count'   => 1
    ],
    'FreeBox'                  => [
        'handler' => \process\workbunny\rabbitmq\FreeBox::class,
        'count'   => 1
    ],
    'InviteRecharge'           => [
        'handler' => \process\workbunny\rabbitmq\InviteBuilderDelayed::class,
        'count'   => 1
    ],
    'OrderSuccess'             => [
        'handler' => \process\workbunny\rabbitmq\OrderSuccess::class,
        'count'   => 1
    ],
    'RollStart'                => [
        'handler' => \process\workbunny\rabbitmq\RollStartBuilderDelayed::class,
        'count'   => 1
    ],
    'SendToPromotion'          => [
        'handler' => \process\workbunny\rabbitmq\SendToPromotion::class,
        'count'   => 1
    ],
    'SyncGoodsPrice'           => [
        'handler' => \process\workbunny\rabbitmq\SyncGoodsPriceBuilderDelayed::class,
        'count'   => 4
    ],
    'SyncRollDate'             => [
        'handler' => \process\workbunny\rabbitmq\SyncRollDateBuilderDelayed::class,
        'count'   => 1
    ],
    'SystemDailyNewspaper'     => [
        'handler' => \process\workbunny\rabbitmq\SystemDailyNewspaperBuilderDelayed::class,
        'count'   => 1
    ],
];
