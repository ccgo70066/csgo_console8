<?php declare (strict_types=1);
// +----------------------------------------------------------------------
// | swiftAdmin 极速开发框架 [基于WebMan开发]
// +----------------------------------------------------------------------
// | Copyright (c) 2020-2030 http://www.swiftadmin.net
// +----------------------------------------------------------------------
// | swiftAdmin.net High Speed Development Framework
// +----------------------------------------------------------------------
// | Author: meystack <coolsec@foxmail.com> Apache 2.0 License
// +----------------------------------------------------------------------
namespace app\common\library;

/**
 * RESULT Code Class
 */
class ResultCode {
    const SUCCESS = [
        'code'   => 200,
        'status' => 'SUCCESS',
        'msg'    => 'Request succeeded',
    ];

    const REGISTERSUCCESS = [
        'code'   => 200,
        'status' => 'REGISTERSUCCESS',
        'msg'    => 'Registration succeeded',
    ];

    const LOGINSUCCESS = [
        'code'   => 200,
        'status' => 'LOGINSUCCESS',
        'msg'    => 'Login succeeded',
    ];

    const LOGINOUTSUCCESS = [
        'code'   => 200,
        'status' => 'LOGINOUTSUCCESS',
        'msg'    => 'Logout succeeded',
    ];

    const AUTH_ERROR = [
        'code'   => -100,
        'status' => 'AUTH_ERROR',
        'msg'    => 'No permission',
    ];

    const INVALID = [
        'code'   => -101,
        'status' => 'INVALID',
        'msg'    => 'Operation failed',
    ];

    const PARAMERROR = [
        'code'   => -102,
        'status' => 'PARAMERROR',
        'msg'    => 'Invalid request parameters',
    ];

    const TOKEN_INVALID = [
        'code'   => -103,
        'status' => 'TOKEN_INVALID',
        'msg'    => 'Token verification failed',
    ];

    const API_DISABLE = [
        'code'   => -104,
        'status' => 'API_DISABLE',
        'msg'    => 'This API is disabled',
    ];

    const METHOD_INVALID = [
        'code'   => -105,
        'status' => 'METHOD_INVALID',
        'msg'    => 'Incorrect request method',
    ];

    const DAY_INVALID = [
        'code'   => -106,
        'status' => 'DAY_INVALID',
        'msg'    => 'Daily API call limit reached',
    ];

    const API_SPEED_INVALID = [
        'code'   => -107,
        'status' => 'API_SPEED_INVALID',
        'msg'    => 'API request rate limit exceeded',
    ];

    const CEILING_INVALID = [
        'code'   => -108,
        'status' => 'CEILING_INVALID',
        'msg'    => 'Total quota exhausted',
    ];

    const USPWDERROR = [
        'code'   => -109,
        'status' => 'USPWDERROR',
        'msg'    => 'Incorrect username or password',
    ];

    const STATUSEXCEPTION = [
        'code'   => -110,
        'status' => 'STATUSEXCEPTION',
        'msg'    => 'User account is disabled',
    ];

    const ACCESS_TOKEN_TIMEOUT = [
        'code'   => -300,
        'status' => 'ACCESS_TOKEN_TIMEOUT',
        'msg'    => 'Access token expired',
    ];

    const ACCESS_TOKEN_INVALID = [
        'code'   => -301,
        'status' => 'ACCESS_TOKEN_INVALID',
        'msg'    => 'Failed to obtain token',
    ];

    const SESSION_TIMEOUT = [
        'code'   => -302,
        'status' => 'SESSION_TIMEOUT',
        'msg'    => 'Session expired',
    ];

    const UNKNOWN = [
        'code'   => -990,
        'status' => 'UNKNOWN',
        'msg'    => 'Unknown error',
    ];

    const EXCEPTION = [
        'code'   => -991,
        'status' => 'EXCEPTION',
        'msg'    => 'System exception',
    ];

    const VERSION_ERROR = [
        'code'   => -992,
        'status' => 'VERSION_ERROR',
        'msg'    => 'Version error',
    ];

    const SYSTEM_DISABLE = [
        'code'   => -993,
        'status' => 'SYSTEM_DISABLE', // 修复原代码BUG：原来是 VERSION_ERROR，和上面重复了
        'msg'    => 'Modification of system attributes is prohibited',
    ];

    const LACKPARAME = [
        'code'   => -994,
        'status' => 'LACKPARAME',
        'msg'    => 'Missing request parameters',
    ];
}
