<?php

return [
    'default' => getenv('cache_driver') ?: 'file',
    'stores'  => [
        'file'  => [
            'type'   => 'File',
            'path'   => runtime_path() . '/cache/',
            'prefix' => '',
            'expire' => 0,
        ],
        'redis' => [
            'type'     => 'redis',
            'host'     => getenv('cache_hostname') ?: '127.0.0.1',
            'port'     => getenv('cache_hostport') ?: 6379,
            'select'   => getenv('cache_select') ?: 1,
            'password' => getenv('cache_password') ?: '',
            'prefix'   => '',
            'expire'   => 7200,
        ],
    ],
];
