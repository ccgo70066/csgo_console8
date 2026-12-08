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

return [
    'default' => [
        'host'     => getenv('cache_hostname') ?: '127.0.0.1',
        'password' => getenv('cache_password') ?: '123456',
        'port'     => (int)(getenv('cache_hostport') ?: 6379),
        'database' => (int)(getenv('cache_select') ?: 1),
    ],
    'cache' => [
        'host'     => getenv('cache_hostname') ?: '127.0.0.1',
        'password' => getenv('cache_password') ?: '123456',
        'port'     => (int)(getenv('cache_hostport') ?: 6379),
        'database' => (int)(getenv('cache_select') ?: 1),
    ],
];
