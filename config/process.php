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

return array_merge([
    // File update detection and automatic reload
    'monitor' => [
        'handler'     => process\Monitor::class,
        'reloadable'  => false,
        'constructor' => [
            // Monitor these directories
            'monitor_dir'        => [
                app_path(),
                config_path(),
                base_path() . '/process',
                base_path() . '/support',
                base_path() . '/resource',
                base_path() . '/.env',
            ],
            // Files with these suffixes will be monitored
            'monitor_extensions' => ['php', 'html', 'htm', 'env']
        ]
    ],
    // 裸 Redis list 队列消费（读取生产端 rPush 的 queue:xxx），队列与消费者配置见 config/queue.php
    'queue-list' => [
        'handler' => process\QueueList::class,
        // BRPOP 是原子弹出，多机/多进程同时消费不会重复，需要提速可调大
        'count'   => 1,
    ],
], getenv('task_server') == '0' ? [] : [
    'task-crontab' => [
        'handler' => process\Task::class,
    ]],
);
