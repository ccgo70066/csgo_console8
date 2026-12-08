<?php


return [
    'AutoOpen'                 => [
        'handler' => \process\workbunny\rabbitmq\AutoOpenBuilderDelayed::class,
        'count'   => 1
    ],
    'InviteRecharge'           => [
        'handler' => \process\workbunny\rabbitmq\InviteBuilderDelayed::class,
        'count'   => 1
    ],
    'RollStart'                => [
        'handler' => \process\workbunny\rabbitmq\RollStartBuilderDelayed::class,
        'count'   => 1
    ],
    'SystemDailyNewspaper'     => [
        'handler' => \process\workbunny\rabbitmq\SystemDailyNewspaperBuilderDelayed::class,
        'count'   => 1
    ],
    'AnchorStatistics'         => [
        'handler' => \process\workbunny\rabbitmq\AutoAnchorStatisticsBuilderDelayed::class,
        'count'   => 1
    ],
    'AnchorDayStatistics'      => [
        'handler' => \process\workbunny\rabbitmq\AutoAnchorDayStatisticsBuilderDelayed::class,
        'count'   => 1
    ],
    'SyncRollDate'             => [
        'handler' => \process\workbunny\rabbitmq\SyncRollDateBuilderDelayed::class,
        'count'   => 1
    ],
    'SyncGoodsPrice'           => [
        'handler' => \process\workbunny\rabbitmq\SyncGoodsPriceBuilderDelayed::class,
        'count'   => 4
    ],
    'batchCreateRecoveryOrder' => [
        'handler' => \process\workbunny\rabbitmq\BatchCreateRecoveryOrderBuilderDelayed::class,
        'count'   => 1
    ],
    'FreeBox'                  => [
        'handler' => \process\workbunny\rabbitmq\FreeBox::class,
        'count'   => 1
    ],
    'OrderSuccess'             => [
        'handler' => \process\workbunny\rabbitmq\OrderSuccess::class,
        'count'   => 1
    ],
    'SendToPromotion'          => [
        'handler' => \process\workbunny\rabbitmq\SendToPromotion::class,
        'count'   => 1
    ],
    'AutoCheckRecoveryOrder'   => [
        'handler' => \process\workbunny\rabbitmq\AutoCheckRecoveryOrderBuilderDelayed::class,
        'count'   => 1
    ],
];
