<?php

// +----------------------------------------------------------------------
// | swiftAdmin 极速开发框架 [基于 WebMan 开发]
// +----------------------------------------------------------------------
// | Copyright (c) 2022-2030 http://www.swiftadmin.net
// +----------------------------------------------------------------------
// | swiftAdmin.net High Speed Development Framework
// +----------------------------------------------------------------------
// | Author: meystack <coolsec@foxmail.com> Apache 2.0 License
// +----------------------------------------------------------------------

use Webman\Route;

// 加载自定义路由
$defineRoute = require __DIR__ . '/defineRoute.php';
if ($defineRoute && is_array($defineRoute)) {
    foreach ($defineRoute as $key => $value) {
        Route::any($key, $value);
    }
}
function forbidden()
{
    return response('', 404);
}


Route::any('/', function () {
    // 登录入口session缓存
    request()->session()->set('AdminLogin', ['_security' => request()->buildToken()]);
    return redirect('/admin/login');
});

Route::any('/captcha', [\app\admin\controller\Login::class, 'captcha']);


// webman 2.x 要求回调参数带类型声明，否则参数注入失败（404 会变成 400）
Route::fallback(function (\Webman\Http\Request $request) {
    $pathInfo = parse_url(request()->url());
    if (!isset($pathInfo['path'])) {
        $parseApp = ['index'];
    } else {
        $parseApp = explode('/', ltrim($pathInfo['path'], '/'));
    }
    if ($request->expectsJson()) {
        return json(['code' => 404, 'msg' => '404 not found']);
    }

    if (getenv('console_switch') == 1) {
        $rul = str_replace('admin/admin', 'admin', 'http://' . $request->host() . '/admin/login');
        return redirect($rul);
    }
    return response(request_error(current($parseApp)), 404);
});
