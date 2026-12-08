<?php

return [
    'default'     => 'mysql',
    'connections' => [
        'mysql' => [
            'type'            => 'mysql',
            'hostname'        => getenv('database_hostname') ?: '127.0.0.1',
            'database'        => getenv('database_database') ?: 'db',
            'username'        => getenv('database_username') ?: 'root',
            'password'        => getenv('database_password') ?: '123456',
            'hostport'        => getenv('database_hostport') ?: '3306',
            'params'          => [],
            'charset'         => getenv('database_charset') ?: 'utf8mb4',
            'prefix'          => getenv('database_prefix') ?: 'aa_',
            'break_reconnect' => true, // 断线重连
            'fields_strict'   => true, // 是否严格检查字段是否存在
            'trigger_sql'     => false, // 关闭SQL监听日志
            'fields_cache'    => false, // 开启字段缓存
        ],
        'csgo_stats' =>
            [
                'type'            => 'mysql',
                'hostname'        => getenv('database_hostname') ?: '127.0.0.1',
                'database'        => 'csgo_stats',
                'username'        => getenv('database_username') ?: 'root',
                'password'        => getenv('database_password') ?: '123456',
                'hostport'        => getenv('database_hostport') ?: '3306',
                'params'          => [],
                'charset'         => 'utf8mb4',
                'prefix'          => '',
                'break_reconnect' => true, // 断线重连
                'fields_strict'   => true, // 是否严格检查字段是否存在
                'trigger_sql'     => false, // 关闭SQL监听日志
                'fields_cache'    => false, // 开启字段缓存
            ],
        'mongo' => [
            'type'            => 'mongo',
            'hostname'        => getenv('mongodb_hostname') ?: '127.0.0.1',
            'database'        => getenv('mongodb_database') ?: 'db_coco',
            'username'        => getenv('mongodb_username') ?: 'admin',
            'password'        => getenv('mongodb_password') ?: '123456',
            'port'            => getenv('mongodb_port') ?: '27017',
            'prefix'          => getenv('mongodb_prefix') ?: 'aa_',
            'charset'         => 'utf8',
            'resultset_type'  => 'array',
            'datetime_format' => 'Y-m-d H:i:s', // 时间字段取出后的默认时间格式
            'pk_convert_id'   => true,
        ],
    ],
];
