<?php

namespace app\common\middleware;

use Webman\MiddlewareInterface;
use Webman\Http\Response;
use Webman\Http\Request;

/**
 * 配置初始化
 * @package app\common\middleware
 */
class ConfigInit implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        gateway_init();
        return $handler($request);
    }
}
