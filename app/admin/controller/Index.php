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
namespace app\admin\controller;

use app\AdminController;
use app\common\library\Email;
use app\common\library\Ftp;
use app\common\model\system\Config;
use app\common\model\system\SysNotices;
use system\Random;
use think\cache\driver\Memcached;
use think\cache\driver\Redis;
use think\facade\Cache;
use think\facade\Db;
use Webman\Event\Event;

class Index extends AdminController
{

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \Exception
     */
    public function index()
    {
        $web_socket_url = getenv('web_socket_url');
        return view('index/index', ['web_socket_url' => $web_socket_url]);
    }

    /**
     * 控制台首页
     * @return mixed
     * @throws \think\db\exception\BindParamException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function console()
    {
        if (!$this->auth->check('/index/console')) {
            return view('index/console_403');
        }


        return view('/index/console_403', []);
    }

    /**
     * 分析页
     * @return mixed
     */
    public function analysis(): \support\Response
    {
        return view('/index/analysis');
    }

    /**
     * 监控页
     * @return mixed
     */
    public function monitor(): \support\Response
    {
        return view('/index/monitor');
    }

    /**
     * 获取系统配置
     */
    public function basecfg(): \support\Response
    {
        $config = Config::all();
        $config['fsockopen'] = function_exists('fsockopen');
        $config['stream_socket_client'] = function_exists('stream_socket_client');
        return view('/index/basecfg', ['config' => $config]);
    }


    /**
     * 获取系统配置
     */
    public function baseconfig(): \support\Response
    {
        $config = Config::all();
        $config['fsockopen'] = function_exists('fsockopen');
        $config['stream_socket_client'] = function_exists('stream_socket_client');
        return view('/index/baseconfig', ['config' => $config]);
    }

    /**
     * 编辑系统配置
     *
     * @param array $config
     * @return \support\Response
     * @throws \Psr\SimpleCache\InvalidArgumentException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function baseSet(): \support\Response
    {
        if (request()->isPost()) {
            $config = [];
            $post = request()->all();
            $list = Config::select()->toArray();
            foreach ($list as $key => $value) {
                $name = $value['name'];
                if (isset($post[$name])) {
                    $option['id'] = $value['id'];
                    if ('array' == trim($value['type'])) {
                        $option['value'] = json_encode($post[$name], JSON_UNESCAPED_UNICODE);
                    }else {
                        $option['value'] = $post[$name];
                    }

                    $config[$key] = $option;
                }
            }

            try{
                (new Config())->saveAll($config);
                $env = base_path() . '/.env';
                $parse = parse_ini_file($env, true);
                $parse['cache_driver'] = $post['cache_type'];
                $parse['cache_hostname'] = $post['cache_host'];
                $parse['cache_hostport'] = $post['cache_port'];
                $parse['cache_select'] = min($post['cache_select'], 1);
                $parse['cache_username'] = $post['cache_user'];
                $parse['cache_password'] = $post['cache_pass'];
                write_file($env, parse_array_ini($parse));
            }catch (\Throwable $th){
                error_log_out($th);
                return $this->error($th->getMessage());
            }

            // 清理系统缓存
            $configList = Cache::get('config_list');
            foreach ($configList as $item) {
                Cache::delete($item);
            }
        }

        return $this->success('保存成功!');
    }

    /**
     * FTP测试上传
     */
    public function testFtp(): \support\Response
    {
        if (request()->isPost()) {
            if (Ftp::instance()->ftpTest(request()->post())) {
                return $this->success('上传测试成功！');
            }
        }

        return $this->error('上传测试失败！');
    }

    /**
     * 邮件测试
     */
    public function testEmail()
    {
        if (request()->isPost()) {
            $info = Email::instance()->testEMail(request()->post());
            return $info === true ? $this->success('测试邮件发送成功！') : $this->error($info);
        }
    }

    /**
     * 缓存测试
     */
    public function testCache()
    {
        if (request()->isPost()) {
            $param = request()->post();
            if (!isset($param['type']) || empty($param['host']) || empty($param['port'])) {
                return $this->error('参数错误!');
            }

            $options = [
                'host'     => $param['host'],
                'port'     => (int)$param['port'],
                'username' => $param['user'],
                'password' => $param['pass']
            ];

            try{
                if (strtolower($param['type']) == 'redis') {
                    $drive = new Redis($options);
                }else {
                    $drive = new Memcached($options);
                }
            }catch (\Throwable $th){
                error_log_out($th);
                return $this->error($th->getMessage());
            }

            if ($drive->set('test', 'cacheOK', 1000)) {
                return $this->success('缓存测试成功！');
            }else {
                return $this->error('缓存测试失败！');
            }
        }

        return false;
    }
}
