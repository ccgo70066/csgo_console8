<?php

namespace app\admin\controller;

use app\AdminController;
use app\admin\service\AdminTwoFactorService;
use app\common\model\system\Admin;
use app\common\model\system\LoginLog;
use Gregwar\Captcha\CaptchaBuilder;
use Psr\SimpleCache\InvalidArgumentException;
use support\Response;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use Webman\Event\Event;
use Webman\Http\Request;
use think\facade\Db;

class Login extends AdminController
{
    /**
     * 初始化方法
     * @return void
     * @throws \Exception
     */
    public function __construct()
    {
        parent::__construct();
        $this->model = new Admin();
        $this->JumpUrl = '/admin/index';
    }

    /**
     * 登录函数
     * @return Response
     * @throws InvalidArgumentException
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function index(): \support\Response
    {
        // 禁止重复访问
        if (isset(request()->adminInfo['id'])) {
            return $this->redirect('/admin/index');
        }

        if (request()->isPost()) {
            $user = request()->post('name');
            $pwd = request()->post('pwd');
            $captcha = request()->post('captcha');
//            if ((isset(request()->adminInfo['count'])
//                    && request()->adminInfo['count'] >= 5)
//                && (isset(request()->adminInfo['time'])
//                    && request()->adminInfo['time'] >= strtotime('- 5 minutes'))
//            ) {
//                $error = '错误次数过多，请稍后再试！';
//                $this->writeLoginLogs($error);
//                return $this->error($error);
//            }

            // 验证码
            if (isset(request()->adminInfo['isCaptcha'])) {
                if (!$captcha || !$this->captchaCheck($captcha)) {
                    $error = '验证码错误！';
                    $this->writeLoginLogs($error);
                    return $this->error($error);
                }
            }

            // 验证表单令牌
            if (!request()->checkToken('__token__', \request()->all())) {
                $error = '表单令牌错误！';
                $this->writeLoginLogs($error);
                return $this->error($error, '', ['token' => token()]);
            } else {
                $result = Admin::checkLogin($user, $pwd);
                if (empty($result)) {
                    request()->adminInfo['time'] = time();
                    request()->adminInfo['isCaptcha'] = true;
                    request()->adminInfo['count'] = isset(request()->adminInfo['count']) ? request()->adminInfo['count'] + 1 : 1;
                    request()->session()->set(AdminSession, request()->adminInfo);
                    $error = '用户名或密码错误！';
                    $this->writeLoginLogs($error);
                    Event::emit('adminLoginError', \request()->all());
                    return $this->error($error, '', ['token' => token()]);
                }

                if ($result['status'] !== 1) {
                    $error = '账号已被禁用！';
                    $this->writeLoginLogs($error);
                    return $this->error($error);
                }

                // 开启二次验证时先挂起登录态，动态口令校验通过后再写入登录态
                if (AdminTwoFactorService::enabled()) {
                    return $this->pendingTwoFactor($result);
                }

                return $this->loginPassed($result);
            }
        }

        return view('login/index', [
            'captcha' => request()->adminInfo['isCaptcha'] ?? false,
        ]);
    }

    /**
     * 二次验证页面：首次登录绑定验证器，之后校验动态口令
     * @return Response
     */
    public function twoFactor(): \support\Response
    {
        $pending = $this->twoFactorPending();
        if (request()->isPost()) {
            // 验证表单令牌
            if (!request()->checkToken('__token__', \request()->all())) {
                $error = '表单令牌错误！';
                return $this->error($error, '', ['token' => token()]);
            }

            if (empty($pending)) {
                $error = '二次验证已过期，请重新登录！';
                $this->writeLoginLogs($error);
                return $this->error($error, '', ['token' => token()]);
            }

            return $this->twoFactorCheck($pending);
        }

        if (empty($pending)) {
            return $this->redirect(url('/login/index'));
        }

        $admin = $pending['admin'];
        $secret = AdminTwoFactorService::secret((int)$admin['id']);
        if (empty($secret)) {
            // 密钥在账号密码校验通过时已下发，缺失时补发一次
            $secret = AdminTwoFactorService::refreshSecret((int)$admin['id']);
        }

        return view('login/two_factor', [
            'name' => $admin['name'],
            'bind' => $pending['bind'],
            'secret' => AdminTwoFactorService::formatSecret($secret),
            'otp_url' => AdminTwoFactorService::otpAuthUrl((string)$admin['name'], $secret),
        ]);
    }

    /**
     * 待验证状态检测，校验开关、时效与账号状态
     * @return array 空数组表示待验证状态无效
     */
    private function twoFactorPending(): array
    {
        if (!AdminTwoFactorService::enabled()) {
            return [];
        }

        $pending = request()->session()->get(AdminTwoFactorService::PENDING_SESSION);
        if (empty($pending['id'])) {
            return [];
        }

        if (time() - intval($pending['time'] ?? 0) > AdminTwoFactorService::PENDING_EXPIRE) {
            $this->clearTwoFactorPending();
            return [];
        }

        $admin = Admin::find($pending['id']);
        if (empty($admin) || $admin['status'] !== 1) {
            $this->clearTwoFactorPending();
            return [];
        }

        $pending['admin'] = $admin;
        return $pending;
    }

    /**
     * 校验动态口令
     * @param array $pending 待验证状态
     * @return Response
     */
    private function twoFactorCheck(array $pending): \support\Response
    {
        $admin = $pending['admin'];
        $code = trim((string)request()->post('code'));
        if (!AdminTwoFactorService::verify(AdminTwoFactorService::secret((int)$admin['id']), $code)) {
            $pending['error_count'] = intval($pending['error_count'] ?? 0) + 1;
            request()->session()->set(AdminTwoFactorService::PENDING_SESSION, $pending);

            if ($pending['error_count'] >= AdminTwoFactorService::MAX_ERROR) {
                $this->clearTwoFactorPending();
                $error = '动态口令错误次数过多，请重新登录！';
            } else {
                $error = '动态口令错误！';
            }

            $this->writeLoginLogs($error, 0, (string)$admin['name']);
            Event::emit('adminLoginError', \request()->all());
            return $this->error($error, '', ['token' => token()]);
        }

        // 首次绑定：口令校验通过后密钥才正式生效
        if (empty($pending['bind'])) {
            AdminTwoFactorService::markBound((int)$admin['id']);
        }

        $this->clearTwoFactorPending();
        return $this->loginPassed($admin);
    }

    /**
     * 账号密码通过后挂起登录态，等待动态口令校验
     * @param Admin $admin 管理员数据
     * @return Response
     * @throws \Exception
     */
    private function pendingTwoFactor($admin): \support\Response
    {
        $bound = AdminTwoFactorService::isBound($admin);

        // 未绑定则重新下发密钥，绑定成功后才生效
        $bound || AdminTwoFactorService::refreshSecret((int)$admin['id']);

        request()->session()->set(AdminTwoFactorService::PENDING_SESSION, [
            'id'          => (int)$admin['id'],
            'name'        => $admin['name'],
            'bind'        => $bound ? 1 : 0,
            'time'        => time(),
            'error_count' => 0,
        ]);

        $msg = $bound ? '请输入动态口令！' : '请扫码绑定验证器！';
        return $this->success($msg, url('/login/twoFactor'));
    }

    /**
     * 清除待验证状态
     * @return void
     */
    private function clearTwoFactorPending(): void
    {
        request()->session()->delete(AdminTwoFactorService::PENDING_SESSION);
    }

    /**
     * 登录完成：更新登录数据并写入登录态
     * @param Admin $admin 管理员数据
     * @return Response
     */
    private function loginPassed($admin): \support\Response
    {
        $admin->login_ip = request()->getRealIp();
        $admin->login_time = time();
        $admin->count = $admin->count + 1;

        try {
            $admin->save();
            $session = array_merge(request()->adminInfo, $admin->toArray());
            request()->session()->set(AdminSession, $session);
        } catch (\Throwable $th) {
            error_log_out($th);
            return $this->error($th->getMessage());
        }

        $success = '登录成功！';
        $this->writeLoginLogs($success, true, (string)$admin['name']);
        Event::emit('adminLoginSuccess', $admin->toArray());
        return $this->success($success, $this->JumpUrl);
    }

    /**
     * 写入登录日志
     * @param string $error
     * @param int    $status
     * @param string $name 管理员账号，二次验证阶段取不到表单参数时由调用方传入
     * @return void
     */
    private function writeLoginLogs(string $error, int $status = 0, string $name = '')
    {
        $name = $name ?: \request()->input('name');
        $userAgent = \request()->header('user-agent');
        $nickname = $this->model->where('name', $name)->value('nickname');
        if (preg_match('/.*?\((.*?)\).*?/', $userAgent, $matches)) {
            $user_os = substr($matches[1], 0, strpos($matches[1], ';'));
        } else {
            $user_os = '未知';
        }

        $user_browser = preg_replace('/[^(]+\((.*?)[^)]+\) .*?/', '$1', $userAgent);

        $data = [
            'user_ip'      => request()->getRealIp(),
            'user_agent'   => $userAgent,
            'user_os'      => $user_os,
            'user_browser' => $user_browser,
            'name'         => $name,
            'nickname'     => $nickname ?? '未知',
            'error'        => $error,
            'status'       => $status,
        ];

        LoginLog::create($data);
    }
}
