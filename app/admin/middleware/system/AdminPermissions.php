<?php

namespace app\admin\middleware\system;

use app\admin\controller\system\Admin;
use app\admin\library\Auth;
use app\common\library\ResultCode;
use app\common\model\system\Admin as AdminModel;
use app\common\model\system\SystemLog;
use Psr\SimpleCache\InvalidArgumentException;
use support\View;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Db;
use Webman\MiddlewareInterface;
use Webman\Http\Response;
use Webman\Http\Request;

/**
 * 管理员权限
 * @package app\admin\middleware\system
 * @author meystack <
 */
class AdminPermissions implements MiddlewareInterface
{

    /**
     * 不需要鉴权的方法
     * @var array
     */
    protected $noNeedAuth = [
        '/Index/index',
        '/Login/index',
        '/Login/logout',
    ];

    /**
     * 免登录直接访问的控制器（登录、第三方回调）
     * @var array
     */
    protected $noNeedLogin = [
        'login',
        'callback',
    ];

    /**
     * 校验权限
     * @param Request $request
     * @param callable $handler
     * @return Response
     * @throws DataNotFoundException
     * @throws DbException
     * @throws InvalidArgumentException
     * @throws ModelNotFoundException
     */
    public function process(Request $request, callable $handler): Response
    {
        $app        = request()->getApp();
        $controller = request()->getController();
        $action     = request()->getAction();
        $method = '/' . $controller. '/' .$action;

        $AdminLogin = request()->session()->get(AdminSession);
        if (!isset($AdminLogin['id']) && !$this->isNoNeedLogin($controller)) {
            return redirect(url('/login/index'));
        }

        // 判断是否需要鉴权
        $request->adminId  = $AdminLogin['id'] ?? 0;
        $request->adminInfo = $AdminLogin ?? [];
        $method = '/' . $controller. '/' .$action;
       /* if (!in_array($method, $this->noNeedAuth) && !in_array('*', $this->noNeedAuth)) {
            if (!Auth::instance()->SuperAdmin() && !Auth::instance()->check($method, $request->adminId)) {
                if (request()->isAjax()) {
                    return json(['code' => 101, 'msg' => '没有权限']);
                } else {
                    return $this->abortPage('没有权限!', 401);
                }
            }
        }*/

        // 控制器中间件分发
        $id = input('id');
        if (\request()->isPost()) {
            if ($controller == 'system/Admin') {
                if ($data = AdminModel::getById($id)) {
                    $group_id = input('group_id');
                    $group_id = !empty($group_id) ? $group_id . ',' . $data['group_id'] : $data['group_id'];
                    $group_id = array_unique(explode(',', $group_id));
                    if (!Auth::instance()->checkRulesForGroup($group_id)) {
                        return json(ResultCode::AUTH_ERROR);
                    }
                }
            } elseif ($controller == 'system/AdminGroup') {
                if (!empty($id) && $id >= 1) {
                    if (!Auth::instance()->checkRulesForGroup((array)$id)) {
                        return json(ResultCode::AUTH_ERROR);
                    }
                }
            }
        }
        View::assign('auth', Auth::instance());
        View::assign('app', $app);
        View::assign('controller', $controller);
        View::assign('action', $action);
        View::assign('AdminLogin', $AdminLogin);
        $this->writeAdminRequestLogs();
        return $handler($request);
    }

    /**
     * 判断控制器是否免登录访问
     * @param string $controller 控制器名称（可能为 system/Admin 这种多级形式）
     * @return bool
     */
    protected function isNoNeedLogin(string $controller): bool
    {
        $controller = strtolower(basename(str_replace('\\', '/', $controller)));
        return in_array($controller, $this->noNeedLogin, true);
    }

    /**
     * 写入后台操作日志
     * @return void
     * @throws InvalidArgumentException
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function writeAdminRequestLogs()
    {
        if (saenv('system_logs') && request()->method() == 'POST' && !$this->isNoNeedLogin(request()->getController())) {
            $controller = request()->getController();
            $action     = request()->getAction();
            $method = '/' . $controller. '/' .$action;
            $rules = Db::name('admin_rules')
                ->cache('admin_rules_data', 600)->select()->toArray();

            $action_rule = self::arrayFilterFieldValue($rules, 'router', $method)[0] ?? '';
            if (empty($action_rule)) {
                $title = '未知';
            } else {
                $title = $action_rule['title'];
            }
            $controller_text = ($action_rule && $action_rule['pid']) ? Db::name('admin_rules')
                ->where('id', $action_rule['pid'])->value('title')  : '';
            $actionLogs = [
                'module'      =>$controller_text.'/'.$title,
                'controller' => $controller,
                'action'     => $action,
                'params'     => serialize(request()->all()),
                'method'     => request()->method(),
                'code'       => 200,
                'url'        => request()->url(),
                'ip'         => request()->getRealIp(),
                'name'       => session('AdminLogin.name'),
            ];

            $actionLogs['type'] = 2;
            SystemLog::write($actionLogs);
        }
    }

    /**
     * 错误页面
     * @param int $code
     * @param string $msg
     * @return \support\Response
     */
    public function abortPage(string $msg = '', int $code = 404): Response
    {
        $exception = config('app.exception_template');
        if (isset($exception[$code])) {
            $template = @file_get_contents($exception[$code]);
        } else {
            $template = $msg;
        }

        return \response($template, $code);
    }

    /**
     * 获取符合字段和字段值的数组集合
     * @param array $data 待过滤数组
     * @param string $field 要查找的字段
     * @param $value string 要查找的字段值
     * @return array 返回所有符合要求的数组集合
     */
    public static function arrayFilterFieldValue(array $data, string $field, $value)
    {
        $data = array_filter($data, function ($row) use ($field, $value) {
            if (isset($row[$field])) {
                return $row[$field] == $value;
            }
        });
        return array_values($data);
    }
}
