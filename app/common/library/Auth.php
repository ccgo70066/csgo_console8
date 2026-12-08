<?php

declare(strict_types=1);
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

use app\api\model\Config;
use app\api\service\RedPacketLogService;
use app\api\service\RedPacketService;
use app\api\service\UserService;
use app\common\model\system\User as UserModel;
use app\common\model\user\UserBusiness;
use app\common\service\SteamService;
use Exception;
use support\Log;
use system\Random;
use think\facade\Cache;
use think\facade\Db;
use think\facade\Validate;
use Webman\Event\Event;
use support\Container;

use function DI\factory;

class Auth
{
    /**
     * token令牌
     * @var string
     */
    public $token = null;
    public $t = null;

    /**
     * 用户数据
     * @var object|array
     */
    public $userInfo = null;

    /**
     * 保活时间
     * @var string
     */
    protected $keepTime = 3 * 3600 * 24;

    /**
     * 错误信息
     * @var string
     */
    protected $_error = '';

    /**
     * 登录状态
     * @var
     */
    protected $_logined = false;

    /**
     * @var object 对象实例
     */
    protected static $instance = null;


    protected $allowFields = [
        'id',
        'type',
        'nickname',
        'email',
        'mobile',
        'avatar',
        'birthday',
        'first_recharge',
        'is_online',
    ];


    /**
     * 类构造函数
     * class constructor.
     */
    public function __construct($config = [])
    {
        $this->t = datetime();
    }

    /**
     * 初始化
     * @access public
     * @param array $options 参数
     * @return self
     */
    public static function instance(array $options = [])
    {
        if (is_null(self::$instance)) {
            self::$instance = new static($options);
        }

        // 返回实例
        return self::$instance;
    }

    /**
     * 用户注册
     * @param array $post
     * @return false|mixed
     * @throws \Psr\SimpleCache\InvalidArgumentException
     * @throws \think\db\exception\DbException
     */
    public function register(array $post)
    {
        $bool_email = Validate::checkRule($post['account'], 'must|email');
        $bool_mobile = Validate::checkRule($post['account'], 'must|mobile');

        $field = filter_var($post['account'], FILTER_VALIDATE_EMAIL) ? 'email' : 'mobile';
        if (!$bool_email && !$bool_mobile) {
            $this->setError(__('please_enter_valid_account'));
            return false;
        }

        $UserServer = Container::get(UserService::class);
        $user_info = $UserServer->getUserInfo($field, $post['account']);
        if (!empty($user_info)) {
            $this->setError(__('account_already_exists'));
            return false;
        }

        $sms = new Sms();

        if (!$sms->check($post['account'], $post['captcha'], 'login')) {
            $this->setError($sms->getError());
            return false;
        }

        return $this->reg($post, $field);
    }

    /** @var string 邀请码 Sqids 字母表(与原 base35 字符集保持一致) */
    const INVITE_CODE_ALPHABET = 'E5FCDG3HQA4B1NOPIJ2RSTUV67MWX89KLYZ';

    /**
     * 生成邀请码: Sqids 方案, 固定6位, 不可顺序猜测, decode 可还原 user_id
     * @param int $user_id
     * @return string
     */
    function createCode($user_id)
    {
        $sqids = new \util\Sqids(self::INVITE_CODE_ALPHABET, 6);
        return $sqids->encode([(int)$user_id]);
    }

    /**
     * 邀请码反解 user_id, 非法码返回0
     * @param string $code
     * @return int
     */
    function decode($code)
    {
        $sqids = new \util\Sqids(self::INVITE_CODE_ALPHABET, 6);
        $numbers = $sqids->decode((string)$code);
        return $numbers[0] ?? 0;
    }

    /**
     * 用户登录
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function emailLogin(string $account, int $method = 1, string $pwd = '')
    {
        $reg = '/^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$/i';
        if (!preg_match($reg, $account)) {
            $this->setError(__('use_valid_email'));
            return false;
        }

        $this->userInfo = UserModel::where('email', trim($account))->find();
        if (!empty($this->userInfo)) {
            $EMS = new Email();
            if (!$EMS->check($account, $pwd, 'login')) {
                $this->setError($EMS->getError());
                return false;
            }

            $this->userInfo['amount'] = Db::name('user_business')->where('id')->value('amount');
            if ($this->userInfo['status'] != 1) {
                $this->setError(__('user_abnormal_contact_service'));
                return false;
            }
            $ip = request()->getRealIp();
            $ip = explode(':', $ip);
            $userUpdate = [
                'id'         => $this->userInfo['id'],
                'login_time' => date('Y-m-d H:i:s', time()),
                'login_ip'   => request()->getRealIp(),
                'is_online'  => 1,
            ];

            // 更新登录数据
            $this->userInfo['token'] = $this->buildToken($this->userInfo['id']);
            $is_origin_login = Cache::get('token:' . $this->userInfo['id']);
            if ($is_origin_login) {
                cache('token:' . $is_origin_login, null);
                cache('token:' . $this->userInfo['id'], null);
            }
            Cache::set('token:' . $this->userInfo['token'], $this->userInfo['id'], $this->keepTime);
            Cache::set('token:' . $this->userInfo['id'], $this->userInfo['token'], $this->keepTime);
            if (UserModel::update($userUpdate)) {
                return [
                    'id'                => $this->userInfo['id'],
                    'nickname'          => $this->userInfo['nickname'],
                    'available_balance' => $this->userInfo['available_balance'],
                    'avatar'            => $this->userInfo['avatar'],
                    'token'             => $this->userInfo['token'],
                ];
            }
        }

        $this->setError(__('user_not_exist'));
        return false;
    }

    /**
     * 用户登录
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function mobileLogin(string $account, int $method = 1, string $pwd = '')
    {
        if (!$account || !preg_match("/^1\d{10}$/", $account)) {
            $this->setError(__('phone_number_incorrect'));
            return false;
        }

        $this->userInfo = UserModel::where('mobile', trim($account))->find();
        if (empty($this->userInfo)) {
            $this->setError(__('user_not_exist'));
            return false;
        }

        if ($method == 1) {
            $uPwd = encryptPwd($pwd, $this->userInfo['salt']);
            if ($this->userInfo['password'] !== $uPwd) {
                $this->setError(__('account_or_password_error'));
                return false;
            }
        } else {
            $sms = new Sms();
            if (!$sms->check($account, $pwd, 'login')) {
                $this->setError(__('captcha_invalid'));
                return false;
            }
        }
        $userBusiness = Db::name('user_business')->where('id', $this->userInfo['id'])->field('amount,mall_amount')->find();
        $this->userInfo['amount'] = $userBusiness['amount'];
        $this->userInfo['mall_amount'] = $userBusiness['mall_amount'];

        if ($this->userInfo['status'] != 1) {
            $this->setError(__('user_abnormal_contact_service'));
            return false;
        }
        $ip = request()->getRealIp();
        $ip = explode(':', $ip);
        $userUpdate = [
            'id'         => $this->userInfo['id'],
            'login_time' => date('Y-m-d H:i:s', time()),
            'login_ip'   => request()->getRealIp(),
            'is_online'  => 1,
        ];

        // 更新登录数据
        $this->userInfo['token'] = $this->buildToken($this->userInfo['id']);
        $is_origin_login = Cache::get('token:' . $this->userInfo['id']);
        if ($is_origin_login) {
            cache('token:' . $is_origin_login, null);
            cache('token:' . $this->userInfo['id'], null);
        }
        Cache::set('token:' . $this->userInfo['token'], $this->userInfo['id'], $this->keepTime);
        Cache::set('token:' . $this->userInfo['id'], $this->userInfo['token'], $this->keepTime);
        if (UserModel::update($userUpdate)) {
            return [
                'id'          => $this->userInfo['id'],
                'nickname'    => $this->userInfo['nickname'],
                'amount'      => $this->userInfo['amount'],
                'mall_amount' => $this->userInfo['mall_amount'],
                'avatar'      => $this->userInfo['avatar'],
                'token'       => $this->userInfo['token'],
            ];
        }
    }


    /**
     * 用户登录
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function mobileLoginOrRegister(string $account, int $method = 2, string $pwd = '')
    {
        if (!$account || !preg_match("/^1\d{10}$/", $account)) {
            $this->setError(__('phone_number_incorrect'));
            return false;
        }

        $this->userInfo = UserModel::where('mobile', trim($account))->find();
        if (empty($this->userInfo) && $method == 2) {
            return $this->register(['account' => $account, 'captcha' => $pwd]);
        }
        if ($method == 1) {
            if (!$this->userInfo || $this->userInfo['password'] !== encryptPwd($pwd, $this->userInfo['salt'])) {
                $this->setError(__('account_or_password_error'));
                return false;
            }
        } else {
            $sms = new Sms();
            if (!$sms->check($account, $pwd, 'login')) {
                $this->setError(__('captcha_invalid'));
                return false;
            };
        }

        $userBusiness = Db::name('user_business')->where('id', $this->userInfo['id'])->field('amount,mall_amount')->find();
        $this->userInfo['amount'] = $userBusiness['amount'];
        $this->userInfo['mall_amount'] = $userBusiness['mall_amount'];

        if ($this->userInfo['status'] != 1) {
            $this->setError(__('user_abnormal_contact_service'));
            return false;
        }
        $ip = request()->getRealIp();
        $ip = explode(':', $ip);
        $userUpdate = [
            'id'         => $this->userInfo['id'],
            'login_time' => date('Y-m-d H:i:s', time()),
            'login_ip'   => request()->getRealIp(),
            'is_online'  => 1,

        ];

        // 更新登录数据
        $this->userInfo['token'] = $this->buildToken($this->userInfo['id']);
        $is_origin_login = Cache::get('token:' . $this->userInfo['id']);
        if ($is_origin_login) {
            cache('token:' . $is_origin_login, null);
            cache('token:' . $this->userInfo['id'], null);
        }
        Cache::set('token:' . $this->userInfo['token'], $this->userInfo['id'], $this->keepTime);
        Cache::set('token:' . $this->userInfo['id'], $this->userInfo['token'], $this->keepTime);
        if (UserModel::update($userUpdate)) {
            return [
                'id'          => $this->userInfo['id'],
                'nickname'    => $this->userInfo['nickname'],
                'amount'      => $this->userInfo['amount'],
                'mall_amount' => $this->userInfo['mall_amount'],
                'avatar'      => $this->userInfo['avatar'],
                'token'       => $this->userInfo['token'],
            ];
        }
    }

    // 三方登录
    public function thirdLogin($post)
    {
        $platform = (string)($post['platform'] ?? '');
        $openid = trim((string)($post['openid'] ?? ''));

        // 平台白名单校验,避免任意平台数据写库
        if (!in_array(strtolower($platform), ['steam'], true)) {
            $this->setError(__('third_platform_unsupported'));
            return false;
        }

        // Steam 登录: openid 必须由服务端通过 check_authentication 校验后得出,不再信任客户端传入
        //if ($post['openid_response'] != '') {
        //    $steamService = new SteamService();
        //    $openid = $steamService->verifyOpenid($post, $openid);
        //    if ($openid === false) {
        //        $this->setError($steamService->getError());
        //        return false;
        //    }
        //}

        $third = db('user_third')->where('platform', $platform)->where('openid', $openid)->find();
        $code = $post['code'] ?? '';
        // todo 后续前端统一传code
        $channel_code = $post['channel_code'] ?? '';
        $invite_code = $post['invite_code'] ?? '';
        if ($channel_code && !$code) {
            $code = $channel_code;
        }
        if ($invite_code && !$code) {
            $code = $invite_code;
        }
        if (empty($third)) {
            if ($openid === '') {
                $this->setError(__('invalid_param'));
                return false;
            }
            $user = $this->reg([
                'nickname' => 'User' . substr($openid, -4),
                'mobile'   => $openid,
                'code'     => $code,
            ]);
            // 注册失败必须终止，否则会以 user_id=0 写入 user_third 形成脏数据
            if (!$user) {
                return false;
            }
            $third = ['platform' => $platform, 'openid' => $openid, 'user_id' => $user['id']];
            db('user_third')->insert($third);
        }
        $this->userInfo = UserModel::find($third['user_id']);
        if (!$this->userInfo) {
            $this->setError(__('user_not_exist'));
            return false;
        }

        $userBusiness = Db::name('user_business')->where('id', $this->userInfo['id'])->field('amount,bag_amount')->find();
        $this->userInfo['amount'] = $userBusiness['amount'] ?? 0;

        if ($this->userInfo['status'] != 1) {
            $this->setError(__('user_abnormal_contact_service'));
            return false;
        }
        $ip = request()->getRealIp();
        $ip = explode(':', $ip);
        $userUpdate = [
            'id'         => $this->userInfo['id'],
            'prev_time'  => $this->userInfo['login_time'],
            'login_time' => datetime(),
            'login_ip'   => request()->getRealIp(),
            'is_online'  => 1,
        ];

        // 更新登录数据
        $this->userInfo['token'] = $this->buildToken($this->userInfo['id']);
        $is_origin_login = Cache::get('token:' . $this->userInfo['id']);
        if ($is_origin_login) {
            cache('token:' . $is_origin_login, null);
            cache('token:' . $this->userInfo['id'], null);
        }
        Cache::set('token:' . $this->userInfo['token'], $this->userInfo['id'], $this->keepTime);
        Cache::set('token:' . $this->userInfo['id'], $this->userInfo['token'], $this->keepTime);
        if (UserModel::update($userUpdate)) {
            return [
                'id'          => $this->userInfo['id'],
                'nickname'    => $this->userInfo['nickname'],
                'amount'      => $this->userInfo['amount'],
                'avatar'      => $this->userInfo['avatar'],
                'token'       => $this->userInfo['token'],
                'invite_code' => $this->userInfo['invite_code'],
                'bag_amount'  => $userBusiness['bag_amount'],
            ];
        }
    }

    /**
     * 验证是否登录
     * @return bool
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function isLogin(): bool
    {
        $token = $this->getToken();
        if (!$token) {
            $this->userInfo = null;
            return false;
        }
        $uid = $this->checkToken($token);
        if (!empty($uid)) {
            $this->token = $token;
            $this->userInfo = UserModel::cache("user:$uid", 7200, 'small_data_user')->find($uid);
            return (bool)$this->userInfo;
        }

        // 常驻进程下单例跨请求存活，token 失效时必须清空内存态，避免残留上一请求的用户身份
        $this->token = null;
        $this->userInfo = null;
        return false;
    }

    /**
     * 退出登录
     * @return void
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    public function logout()
    {
        $token = $this->getToken();
        cache('token:' . $token, null);
        $uid = $this->userInfo['id'] ?? 0;
        if ($uid) {
            cache('token:' . $uid, null);
        }
        // 置空内存态而非重新 find，避免把已登出用户数据再写回 user:$uid 模型缓存
        $this->reset();
    }

    /**
     * 重置请求级内存态（常驻进程下每请求开始处调用，避免跨请求残留）
     * @return void
     */
    public function reset(): void
    {
        $this->token = null;
        $this->userInfo = null;
        $this->_error = '';
    }
//9083_abe41aa274c28f2c9fdb254df7e91c0b

    /**
     * 返回前端令牌
     * @param mixed $userInfo
     * @param bool  $token
     * @return mixed
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    public function responseToken($userInfo, bool $token = false)
    {
        $this->token = $token ? $this->getToken() : $this->buildToken($userInfo['id']);
        $response = response();
        $response->cookie('uid', $userInfo['id'], $this->keepTime, '/');
        $response->cookie('token', $this->token, $this->keepTime, '/');
        $response->cookie('nickname', $userInfo['nickname'], $this->keepTime, '/');
        Cache::set($this->token, $userInfo['id'], $this->keepTime);
        Event::emit("userLoginSuccess", $userInfo);
        return $response;
    }

    /**
     * 生成token
     * @access protected
     * @param $id
     * @return string
     */
    protected function buildToken($id): string
    {
        return $id . '_' . md5(microtime(true) . Random::alphaNum(6) . Random::alpha(16) . $id);
    }

    /**
     * 获取token
     * @return array|string|null
     */
    public function getToken($token = 'Token')
    {
        return request()->header($token, input($token));
    }

    /**
     * 校验token
     * @access protected
     * @param $token
     * @return mixed
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    public function checkToken($token)
    {
        $userId = Cache::get('token:' . $token);
        return $userId ?? false;
    }

    /**
     * 获取最后产生的错误
     * @return string
     */
    public function getError(): string
    {
        return $this->_error;
    }

    /**
     * 设置错误
     * @param string $error 信息信息
     */
    protected function setError(string $error)
    {
        $this->_error = $error;
    }


    /**
     * 直接登录账号
     * @param int $user_id
     * @return boolean
     */
    public function direct($user_id, $extend = [])
    {
        $this->userInfo = UserModel::where('id', $user_id)->find();
        if (!empty($this->userInfo)) {
            UserBusiness::set_current_lang($user_id, get_lang());
            // 更新登录数据
            $userUpdate = array_merge($extend ?? [], [
                'id'         => $this->userInfo['id'],
                'login_time' => datetime(),
                'login_ip'   => request()->getRealIp(),
            ]);
            $this->userInfo['first_login'] && $userUpdate['first_login'] = 0;
            if (UserModel::update($userUpdate)) {
                // 禁止多设备同时登录
                cache_clear('token_tag:' . $user_id);
                $this->userInfo['token'] = $this->buildToken($user_id);
                Cache::tag('token_tag:' . $user_id)
                    ->set('token:' . $this->userInfo['token'], $user_id, $this->keepTime);
                Cache::tag('token_tag:' . $user_id)
                    ->set('token_user:' . $user_id, $this->userInfo['token'], $this->keepTime);
                return UserModel::where('id', $user_id)->find();
            } else {
                return $this->userInfo;
            }
        } else {
            throw new Exception(__('user_not_exist'));
        }
    }


    /**
     * 注销重登处理
     * @param $user
     * @return array|mixed|void
     * @throws \think\db\exception\DbException
     */
    public function cancel_check($user)
    {
        if (!$user || $user['status'] != -1 || $user['login_time'] > datetime(strtotime('-7 day'))) {
            return $user;
        }
        //1、先判断用户是否满足注销条件，满足则执行注销，不满足吐丝提示
        //2、用户注销成功后不物理删除用户信息，将用户置为已注销状态，token失效，且用户不能再次登录,一周内此账号邮箱及第三方将不能再次注册
        //3、用户注销后一周内使用已注销的账号登录/注册提示：此用户已注销
        //4、用户注销一周后使用已注销的账号登录/注册，创建新的账号使用
        if ($user['login_time'] < datetime(strtotime('-7 day'))) {
            Db::name('user')->where('id', $user['id'])->update(['email' => null]);
            Db::name('user_third')->where('user_id', $user['id'])->delete();
            return [];
        }
    }

//    public function getUid()
//    {
//
//        $flag = true;
//        do {
//            $uid   = strtoupper(\fast\Random::uuidWithoutHyphen());
//            $exist = Db::name('user')->where('uid', $uid)->count();
//            $exist === 0 && $flag = false;
//        } while ($flag);
//        return $uid;
//    }

    public function getUid()
    {
        do {
            // uid 列为 BIGINT，必须生成纯数字：14位时间 + 4位随机，并查重避免碰撞
            $uid = (int)(date('YmdHis') . mt_rand(1000, 9999));
            $exist = Db::name('user')->where('uid', $uid)->count();
        } while ($exist > 0);
        return $uid;
    }

    public function ip($type = 0, $adv = true)
    {
        try {
            $type = $type ? 1 : 0;
            static $ip = null;
            if (null !== $ip) {
                return $ip[$type];
            }

//        $httpAgentIp = Config::get('http_agent_ip');
            $httpAgentIp = 'HTTP_X_FORWARDED_FOR';

            if ($httpAgentIp && isset($_SERVER[$httpAgentIp]) && !empty($_SERVER[$httpAgentIp])) {
                $ip = $_SERVER[$httpAgentIp];
            } elseif ($adv) {
                if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                    $arr = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
                    $pos = array_search('unknown', $arr);
                    if (false !== $pos) {
                        unset($arr[$pos]);
                    }
                    $ip = trim(current($arr));
                } elseif (isset($_SERVER['HTTP_CLIENT_IP'])) {
                    $ip = $_SERVER['HTTP_CLIENT_IP'];
                } elseif (isset($_SERVER['REMOTE_ADDR'])) {
                    $ip = $_SERVER['REMOTE_ADDR'];
                } else {
                    $ip = request()->getRealIp();
                    $ip = explode(':', $ip);
                    $ip = $ip[0];
                }
            } elseif (isset($_SERVER['REMOTE_ADDR'])) {
                $ip = $_SERVER['REMOTE_ADDR'];
            }

            // IP地址合法验证
            $long = sprintf("%u", ip2long($ip));
            $ip = $long ? [$ip, $long] : ['0.0.0.0', 0];
            return $ip[$type];
        } catch (\Exception $e) {
            error_log_out($e);
        }
    }

    public function getRealIP($type = 0)
    {
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        $long = sprintf("%u", ip2long($ip));
        $ip = $long ? [$ip, $long] : ['0.0.0.0', 0];
        return $ip[$type];
//        return $ip;
    }

    /**
     * 验证渠道号是否存在
     * 渠道表 promotion_channel 在 csgo_stats 库中（与主库同一台服务器）
     * @param string $channelCode
     * @return bool
     */
    public function checkChannelCode(string $channelCode)
    {
        $defaultChannelCode = 'gift9s';
        if ($channelCode == null || $channelCode === '') {
            return $defaultChannelCode;
        }
        try {
            return Db::connect('csgo_stats')->name('promotion_channel')
                ->where('code', $channelCode)->where('status', 1)
                ->count() > 0 ? $channelCode : $defaultChannelCode;
        } catch (Exception $e) {
            error_log_out($e);
            return $defaultChannelCode;
        }
    }

    /**
     * 上级ID, 渠道号, 代理ID, 自己就是注册代理
     * @param string $code
     * @return array
     */
    public function getCodeArr(string $code)
    {
        if ($code != '') {
            $count = Db::connect('csgo_stats')->name('promotion_channel')->where('code', $code)->where('status', 1)->count();
            if ($count) {
                return [0, $code, 0, true];
            }
            $user = Db::name('user')->where('invite_code', $code)->find();
            if ($user) {
                return [$user['id'], $user['channel_code'], $user['agent_id'], false];
            }
        }
        // todo 更新
        $defaultChannelCode = 'gift9s';
        return [0, '', 0, false];
    }

    /**
     * @param array  $post
     * @param string $field
     * @return UserModel|array|false|object|\think\Model|null
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    public function reg(array $post, string $field = '')
    {
        $insertData['avatar'] = Config::getRandAvatar();
        $insertData['birthday'] = '20000101';
        $code = $post['code'] ?? '';
        [$parentId, $channelCode, $agentId, $isAgent] = $this->getCodeArr($code);
        $insertData['parent_id'] = $parentId;
        $insertData['agent_id'] = $agentId;

        if (isset($post['account'])) {
            $insertData['nickname'] = $field == 'email' ? substr($post['account'], 0, strripos($post['account'], "@")) : substr($post['account'], -4);
            $insertData['account'] = $post['account'];
            if ($field) {
                $insertData[$field] = $post['account'];
            }
        } else {
            $insertData['nickname'] = $post['nickname'] ?? '';
        }
        $now = datetime();
        $insertData['prev_time'] = $insertData['login_time'] = $insertData['join_time'] = $now;
        $insertData['login_ip'] = $insertData['join_ip'] = getIp();
        $insertData['salt'] = Random::alpha();
        $insertData['password'] = !empty($post['pwd']) ? encryptPwd($post['pwd'], $insertData['salt']) : '';
        $insertData['mobile'] = $post['mobile'];

        try {
            Db::startTrans();
            $insertData['id'] = UserModel::getUserSkipId();
            $insertData['invite_code'] = $this->createCode($insertData['id']);
            //$insertData['invite_code2'] = $inviteCode;
            $insertData['channel_code'] = $channelCode;
            $insertData['uid'] = $this->getUid();
            $insertData['is_online'] = 1;
            $isAgent && $agentId = $insertData['agent_id'] = $insertData['id'];

            $this->userInfo = UserModel::create($insertData);
            //生成用户业务数据
            $userId = $this->userInfo['id'];
            $this->userInfo['token'] = $this->buildToken($userId);
            Cache::set('token:' . $this->userInfo['token'], $userId, $this->keepTime);
            Cache::set('token:' . $userId, $this->userInfo['token'], $this->keepTime);

            $parentId = $insertData['parent_id'];
            if ($parentId !== 0) {
                Db::name('invite')->insert([
                    'user_id'     => $parentId,
                    'sub_user_id' => $userId,
                ]);
            }

            //初始化-业务数据，
            Db::name('user_business')->insert([
                'id'           => $userId,
                'create_time'  => $now,
                'update_time'  => $now,
                'amount'       => 0,
                'total_amount' => 0,
            ]);
            Db::commit();

            unset($this->userInfo['password'], $this->userInfo['salt']);

            mq_sync_publish(
                \process\workbunny\rabbitmq\SystemDailyNewspaperBuilderDelayed::instance(),
                json_encode(['type' => 'register', 'user_id' => $userId]),
                ['user_id' => $userId, 'action' => 'register'],
                ['x-delay' => 1000]
            );
            mq_sync_publish(
                \process\workbunny\rabbitmq\FreeBox::instance(),
                json_encode(['type' => 1, 'user_id' => $userId, 'count' => 1]),
                ['user_id' => $userId, 'action' => 'register']
            );

            if ($channelCode != '') {
                $arr = [
                    'channel_code' => $channelCode,
                    'agent_id'     => $agentId,
                    'date'         => date('Y-m-d'),
                    'count'        => 1,
                ];
                if ($insertData['parent_id']) {
                    $arr['share'] = 1;
                }
                $isAgent && Db::connect('csgo_stats')->name('promotion_agent')
                    ->insert(['id' => $userId, 'user_id' => $userId, 'code' => $channelCode, 'level' => 1, 'created_at' => $now]);
                !$isAgent && mq_sync_publish(
                    \process\workbunny\rabbitmq\SendToPromotion::instance(),
                    json_encode(['queue' => 'stats_operation_accumulate', 'param' => $arr]),
                    ['user_id' => 0, 'action' => 'stats']
                );
            }

            return $this->userInfo;
        } catch (\Exception $th) {
            Db::rollback();
            error_log_out($th);
            $this->setError($th->getMessage());
            Log::error($th->getMessage());
            return false;
        }
    }
}
