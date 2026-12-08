<?php
namespace app\common\middleware;

use Webman\MiddlewareInterface;
use Webman\Http\Response;
use Webman\Http\Request;

class AppLang implements MiddlewareInterface
{
    public function process(Request $request, callable $handler) : Response
    {
        // 以请求头 lang 作为返回语言, 未传时默认 en
        // 必须在所有可能产生多语言提示的中间件之前设置, 否则共享的 Translator 单例会残留上一个请求的语言
        locale(get_lang());
        return $handler($request);
    }
}
