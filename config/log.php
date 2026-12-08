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

$defaultHandlers = [
    [
        'class'       => Monolog\Handler\RotatingFileHandler::class,
        'constructor' => [
            runtime_path() . '/logs/webman.log',
            7, //$maxFiles
            Monolog\Level::Debug,
        ],
        'formatter'   => [
            'class'       => Monolog\Formatter\LineFormatter::class,
            'constructor' => [null, 'Y-m-d H:i:s', true],
        ],
    ],
];

return [
    'default' => [
        'handlers' => $defaultHandlers,
    ],
    // webman/redis-queue 2.x 的 Client::connection() 固定调用
    // Log::channel('plugin.webman.redis-queue.default')，而 2.x 的 support\Log::channel()
    // 不再回退到 default 通道，缺键会抛 Undefined array key 把消费进程打死，这里显式声明。
    'plugin.webman.redis-queue.default' => [
        'handlers' => $defaultHandlers,
    ],
];
