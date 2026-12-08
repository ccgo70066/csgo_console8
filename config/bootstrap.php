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
    // 后台强依赖 session（AdminLogin 中间件），必须保留
    support\bootstrap\Session::class,
    // 2.x 起 ORM 引导由插件自身提供，support\ThinkOrm 与 support\bootstrap\LaravelDb 均已废弃
    Webman\ThinkOrm\ThinkOrm::class,
];
