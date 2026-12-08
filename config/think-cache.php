<?php
/**
 * webman/think-cache 2.x 读取的配置键是 think-cache（1.x 为 thinkcache），
 * 这里保持与 config/thinkcache.php 完全一致的取值，避免升级后缓存驱动/库号被静默切换。
 */

return [
    'default' => getenv('cache_driver') ?: 'file',
    'stores'  => [
        'file'  => [
            'type'   => 'file',
            'path'   => runtime_path() . '/cache/',
            'prefix' => '',
            'expire' => 0,
        ],
        'redis' => [
            'type'     => 'redis',
            'host'     => getenv('cache_hostname') ?: '127.0.0.1',
            'port'     => (int)(getenv('cache_hostport') ?: 6379),
            'select'   => (int)(getenv('cache_select') ?: 1),
            'password' => getenv('cache_password') ?: '',
            'prefix'   => '',
            'expire'   => 7200,
            'pool'     => [
                'max_connections' => 5,
                'min_connections' => 1,
                'wait_timeout'    => 3,
                'idle_timeout'    => 60,
                'heartbeat_interval' => 50,
            ],
        ],
    ],
];
