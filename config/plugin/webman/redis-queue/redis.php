<?php

return [
    'default' => [
        'host'    => 'redis://' . (getenv('cache_hostname') ?: '127.0.0.1') . ':' . (getenv('cache_hostport') ?: 6379),
        'options' => [
            'auth'          => getenv('cache_password') ?: '123456',       // 密码，字符串类型，可选参数
            'db'            => getenv('cache_select') ?: 1,            // 数据库
            'prefix'        => '',       // key 前缀
            'max_attempts'  => 5, // 消费失败后，重试次数
            'retry_seconds' => 5, // 重试间隔，单位秒
        ]
    ],
];
