<?php

return [
    'enable'             => 1,
    'host'               => getenv('rabbitmq_host') ?: '127.0.0.1',
    'vhost'              => '/',
    'port'               => 5672,
    'username'           => getenv('rabbitmq_username') ?: 'guest',
    'password'           => getenv('rabbitmq_password') ?: 'guest',
    'mechanisms'         => 'AMQPLAIN',
    'timeout'            => 10,
    'heartbeat'          => 50,
    'heartbeat_callback' => function () {
    },
    'error_callback'     => function (Throwable $throwable) {
    }
];
