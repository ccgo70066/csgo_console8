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

use app\common\model\system\Ems;
use PHPMailer\PHPMailer\PHPMailer;
use system\Random;
use think\facade\Db;

/**
 * 邮件发送类
 *
 */
class Email
{

    /**
     * @var object 对象实例
     */
    protected static $instance = null;

    /**
     * @PHPMailer 对象实例
     */
    protected $mail = [];

    /**
     * 验证码对象
     * @var Ems
     */
    private $Ems;

    /**
     * 验证码过期时间
     * @var string
     */
    private $expireTime = 5; //验证码过期时间（分钟）

    /**
     * 错误信息
     * @var string
     */
    protected $_error = '';

    //默认配置
    protected $config = [
        'smtp_debug' => 4,
        'smtp_host'  => 'smtp.gmail.com',
        'smtp_port'  => '465',
        'smtp_name'  => 'VerificationCode',
        'smtp_user'  => '',
        'smtp_pass'  => '',
        'smtp_test'  => 'majkey@126.com',
    ];

    protected static $maxSendTimes = 450;

    protected static $emailList = [
        'sintiacoustomer@gmail.com'   => 'yzsvgrcdbgwqelpy',
        'amaliyacoustomer@gmail.com'  => 'petqiaftjbpexavo',
        'fildacoustomer@gmail.com'    => 'mxhtghdevsdeszmu',
        'liawaticustomer@gmail.com'   => 'mryayfzgnzpwamke',
        'sineng778899@gmail.com'      => 'sppdrzpcoiaggrld',
        'yourgy2022@gmail.com'        => 'cepuiyuijupzeypv',
        'yourgynetwork2023@gmail.com' => 'hiudwdtpyxgrjtzw',
        'pastchat987@gmail.com'       => 'hrvsuxcmxazolbeh',
        'momohi778899@gmail.com'      => 'uvkncwqzfirslttm',
        'sinona778899@gmail.com'      => 'akxciuwtpbdnhzjd',
        'susanti779988@gmail.com'     => 'cbzbbcboqqbbydpp',
    ];


    /**
     * 邮箱发送计数并切换到下一个邮箱配置
     * @return Email
     */
    public function getConfig()
    {
        $redis = redis();
        foreach (self::$emailList as $account => $password) {
            $usedTimes = $redis->get('sendEmail:' . $account);
            if ($usedTimes && ($usedTimes == -13 || $usedTimes > self::$maxSendTimes)) {
                $this->emailInvalid($account);
                continue;
            }else {
                $getConfigOk = 1;
                redisLock('sendEmail:' . $account, strtotime('tomorrow') - time());
                $this->config['smtp_user'] = $account;
                $this->config['smtp_pass'] = $password;
                break;
            }
        }
        //所有邮箱都发送到450次
        if (empty($getConfigOk)) {
            throw new \Exception(__('all_emails_exceeded_limit', ['times' => self::$maxSendTimes]));
        }
    }

    /**
     * 邮箱已失效,做个记录顺便清除
     * @return Email
     */
    public function emailInvalid($account)
    {
        try{
            dump('邮件' . $account . 'email-redis:' . redis()->get('sendEmail:' . $account));
            if (!empty($this->mail->ErrorInfo)) {
                dump($this->mail->ErrorInfo);
                if (stristr($this->mail->ErrorInfo, 'Daily user sending quota exceeded')
                    || stristr($this->mail->ErrorInfo,'https://github.com/PHPMailer/PHPMailer/wiki/Troubleshooting')
                ) {
                    redis()->set('sendEmail:' . $account, -13, strtotime('tomorrow') - time());
                    throw new \Exception($account . $this->mail->ErrorInfo);
                };
                throw new \Exception($account . $this->mail->ErrorInfo);
            }
        }catch (\Throwable $e){
            error_log_out($e, $this->config);
        }
    }


    /**
     * 类构造函数
     * class constructor.
     */
    public function __construct()
    {
        $arr = [
            'smtp_debug' => '0',
            'smtp_host'  => 'smtp.gmail.com',
            'smtp_port'  => '465',
            'smtp_name'  => 'VerificationCode',
            'smtp_user'  => 'susanti779988@gmail.com',
            'smtp_pass'  => 'cbzbbcboqqbbydpp',
            'smtp_test'  => 'majkey@126.com',
        ];

        $this->getConfig();
        // 此配置项为数组
        if ($email = $arr) {
            $this->config = array_merge($email, $this->config);
        }
        // 创建PHPMailer对象实例
        $this->mail = new PHPMailer();
        $this->mail->CharSet = 'UTF-8';
        $this->mail->IsSMTP();
        // $this->mail->isMail();

        /**
         * 是否开启调试模式
         */
        $this->mail->SMTPDebug = $this->config['smtp_debug'];
        $this->mail->SMTPAuth = true;
        $this->mail->SMTPSecure = 'ssl';
        $this->mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true
            )
        );

        $this->mail->Host = $this->config['smtp_host'];
        $this->mail->Port = $this->config['smtp_port'];
        $this->mail->Username = $this->config['smtp_user'];
        $this->mail->Password = trim($this->config['smtp_pass']);
        $this->mail->SetFrom($this->config['smtp_user'], $this->config['smtp_name']);
        $this->Ems = new Ems();
    }

    /**
     * 初始化
     * @access public
     * @param array $options 参数
     * @return EMAIL
     */
    public static function instance($options = [])
    {
        if (is_null(self::$instance)) {
            self::$instance = new static($options);
        }
        self::$instance->mail->clearAddresses();
        // 返回实例
        return self::$instance;
    }

    /**
     * 设置邮件主题
     * @param string $subject 邮件主题
     * @return $this
     */
    public function Subject(string $subject): Email
    {
        $this->mail->Subject = $subject;
        return $this;
    }

    /**
     * 设置发件人
     * @param string $email 发件人邮箱
     * @param string $name  发件人名称
     * @return $this
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function from(string $email, string $name = ''): Email
    {
        $this->mail->setFrom($email, $name);
        return $this;
    }

    /**
     * 设置邮件内容
     * @param         $MsgHtml
     * @param boolean $isHtml 是否HTML格式
     * @return $this
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function MsgHTML($MsgHtml, bool $isHtml = true): Email
    {
        if ($isHtml) {
            $this->mail->msgHTML($MsgHtml);
        }else {
            $this->mail->Body = $MsgHtml;
        }
        return $this;
    }

    /**
     * 设置收件人
     * @param mixed  $email 收件人,多个收件人以,进行分隔
     * @param string $name  收件人名称
     * @return $this
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function to($email, string $name = ''): Email
    {
        $emailArr = $this->buildAddress($email);
        foreach ($emailArr as $address => $name) {
            $this->mail->addAddress($address, $name);
        }

        return $this;
    }

    /**
     * 添加附件
     * @param string $path 附件路径
     * @param string $name 附件名称
     * @return Email
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function attachment(string $path, string $name = ''): Email
    {
        if (is_file($path)) {
            $this->mail->addAttachment($path, $name);
        }

        return $this;
    }

    /**
     * 构建Email地址
     * @param mixed $emails Email数据
     * @return array
     */
    protected function buildAddress($emails): array
    {
        $emails = is_array($emails) ? $emails : explode(',', str_replace(";", ",", $emails));
        $result = [];
        foreach ($emails as $key => $value) {
            $email = is_numeric($key) ? $value : $key;
            $result[$email] = is_numeric($key) ? "" : $value;
        }

        return $result;
    }

    /**
     * 获取最后一条
     * @param string $email
     * @return Ems|array|mixed|\think\Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getLast(string $email)
    {
        $sms = Ems::where('email', $email)->order('id', 'desc')->find();
        return $sms ?: null;
    }

    /**
     * 发送验证码
     * @param string $email 收件人邮箱
     * @param string $event
     * @return Email
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function captcha(string $email = '', string $event = "default"): Email
    {
        $code = Random::number();
        $array = [
            'code'  => $code,
            'event' => $event,
            'email' => $email,
        ];

        $this->Ems->create($array);
        $content = read_file(base_path() . '/extend/conf/tpl/captcha.tpl');
        $content = str_replace(['{code}', '{site_name}', '{time}'], [$code, saenv('site_name'), date('Y-m-d H:i:s')],
            $content);
        $this->to($email)->Subject(__('email_subject_captcha'))->MsgHTML($content);

        return $this;
    }

    /**
     * 检查验证码
     * @param string $email
     * @param string $code
     * @param string $event
     * @return bool
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */

    public function check(string $email, string $code = '', string $event = "default", $useTimes = 1): bool
    {
        $field = filter_var($email, FILTER_VALIDATE_EMAIL) ? 'email' : 'mobile';
        $result = [];
        if ($field == 'email'){
            $reg = '/^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$/i';
            if (!preg_match($reg, $email)) {
                return false;
            }
            $result = Db::name('ems')->where([
                ['event', '=', $event],
                ['email', '=', $email],
                ['times', '=', 0],   // 验证码使用次数
            ])->order("id", "desc")->find();
        }else{
            if (!$email || !preg_match("/^1\d{10}$/", $email)) {
                $this->setError(__('phone_number_incorrect'));
                return false;
            }
            $result = Db::name('sms')->where([
                ['event', '=', $event],
                ['mobile', '=', $email],
                ['times', '=', 0],   // 验证码使用次数
            ])->order("id", "desc")->find();


        }
        if (!empty($result) && $result['code'] == $code) {
            // 是否过期
            $expires = time() - strtotime($result['create_time']);

            if ($expires <= $this->expireTime * 60) {
                if ($useTimes) {
                    if ($field == 'email'){
                        Db::name('ems')->where('id', $result['id'])->update(['times' => 1]);
                    }else{
                        Db::name('sms')->where('id', $result['id'])->update(['times' => 1]);
                    }

                }
                return true;
            }else {
                $this->setError(__('captcha_expired_now'));
            }
        }else {
            $this->setError(__('captcha_error'));
        }

        return false;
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
     * 发送邮件
     * @return boolean
     */
    public function send(): bool
    {
        $result = false;
        try{
            $result = $this->mail->send();
            if (!$result) {
                dump(datetime() . '邮件发送失败' . $this->config['smtp_user']);
                $this->emailInvalid($this->config['smtp_user']);
            }else {
                redis()->incr('sendEmail:' . $this->config['smtp_user']);
            }
        }catch (\PHPMailer\PHPMailer\Exception|\Exception $e){
            error_log_out($e, $this->config);
            $this->setError($e->getMessage());
        }
        $this->setError($result ? '' : $this->mail->ErrorInfo);
        return $result;
    }

    /**
     * 测试发送
     * @return boolean
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function testEmail($config)
    {
        if (empty($config) || !is_array($config)) {
            return __('missing_required_info');
        }

        $this->config = array_merge($this->config, $config);

        $this->mail->Host = $this->config['smtp_host'];
        $this->mail->Port = $this->config['smtp_port'];
        $this->mail->Username = $this->config['smtp_user'];
        $this->mail->Password = trim($this->config['smtp_pass']);
        $this->mail->SetFrom($this->config['smtp_user'], $this->config['smtp_name']);
        return $this->to($config['smtp_test'])->Subject(__('test_email_subject'))->MsgHTML(__('test_email_body'))->send();
    }

}
