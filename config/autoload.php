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
    'files' => [
        base_path() . '/app/functions.php',
        base_path() . '/app/business.php',
        base_path() . '/support/Request.php',
        base_path() . '/support/Response.php',
        // think-cache 2.x 门面兼容（think\facade\Cache → support\think\Cache）
        base_path() . '/support/think_cache_compat.php',
    ]
];
