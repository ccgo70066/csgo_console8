<?php
/**
 * This file is part of webman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author    walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link      http://www.workerman.net/
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 */

$serverPort = getenv('server_port') ?: 8787;
return [
    'listen'           => 'http://0.0.0.0:' . $serverPort,
    'transport'        => 'tcp',
    'context'          => [],
    'name'             => 'webman',
    'count'            => getenv('app_server') === 'dev' ? 2 : (cpu_count()),
    'user'             => '',
    'group'            => '',
    'reusePort'        => false,
    // rabbitmq 3.x 基于 workerman/coroutine，建连时要求处于 Fiber 上下文，
    // 必须显式指定 Fiber 事件循环（需 revolt/event-loop）
    'event_loop'       => Workerman\Events\Fiber::class,
    'stop_timeout'     => 2,
    'pid_file'         => runtime_path() . '/webman.pid',
    'status_file'      => runtime_path() . '/webman.status',
    'stdout_file'      => runtime_path() . '/logs/stdout.log',
    'log_file'         => runtime_path() . '/logs/workerman.log',
    'max_package_size' => 1000 * 1024 * 1024
];
