<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Workbunny\WebmanRabbitMQ\Connection\Connection;

/**
 * webman-rabbitmq 3.x 连接配置
 *
 * ⚠️ 1.x 的扁平配置（host/vhost/port…）已迁移到这里，键名与取值保持与原 app.php 一致，
 *    避免切换期间新旧消费者连到不同 vhost/账号。
 */
return [
    'default' => [
        'connection'       => Connection::class,
        'connections_pool' => [
            'enable'          => true,
            'min_connections' => 1,
            'max_connections' => 10,
            'idle_timeout'    => 60,
            'wait_timeout'    => 10,
        ],
        'logger'           => null,
        'config'           => [
            'debug'        => false,
            'host'         => getenv('rabbitmq_host') ?: '127.0.0.1',
            'vhost'        => '/',
            'port'         => 5672,
            'username'     => getenv('rabbitmq_username') ?: 'guest',
            'password'     => getenv('rabbitmq_password') ?: 'guest',
            'mechanism'    => 'AMQPLAIN',
            'timeout'      => 10,
            // 重启间隔（消费异常后重连）
            'restart_interval' => 5,
            'channels_pool'    => [
                'max_connections' => null,
                'idle_timeout'    => 60,
                'wait_timeout'    => 10,
            ],
            'client_properties' => [
                'name'    => 'workbunny/webman-rabbitmq',
                'version' => class_exists(InstalledVersions::class)
                    ? InstalledVersions::getVersion('workbunny/webman-rabbitmq')
                    : '',
            ],
            // 心跳回调（1.x 的 heartbeat=50 由 Bunny 默认心跳周期接管）
            'heartbeat_callback' => function () {
            },
        ],
    ],
];
