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
namespace app\admin\controller\config;

use app\AdminController;
use think\facade\Cache;
use app\common\model\system\Config;
use system\Random;
use think\facade\Db;
use Webman\Http\Request;

class Index extends AdminController
{

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * 获取客服配置
     */
    public function box(): \support\Response
    {
        $config = Db::name('config')->where('group', '=', 'box')->column('value,tips,title', 'name');
        return view('config/box', ['config' => $config]);
    }

    /**
     * 获取客服配置
     */
    public function goods(): \support\Response
    {
        $config = Db::name('config')->where('group', '=', 'goods')->column('value,tips,title', 'name');
        return view('config/goods', ['config' => $config]);
    }

    /**
     * 获取客服配置
     */
    public function kefu(): \support\Response
    {
        $config = Db::name('config')->where('group', '=', 'kefu')->column('value,tips,title', 'name');
        return view('config/kefu', ['config' => $config]);
    }

    /**
     * 获取主播配置
     */
    public function anchor(): \support\Response
    {
        $config = Db::name('config')->where('group', '=', 'anchor')->column('value,tips,title', 'name');
        return view('config/anchor', ['config' => $config]);
    }

    /**
     * 获取饰品配置
     */
    public function sys_config(): \support\Response
    {
        $config = Db::name('config')->where('group', '=', 'sys')->column('value,tips,title', 'name');
        return view('config/sys_config', ['config' => $config]);
    }
    public function game(): \support\Response
    {
        $config = Db::name('config')->where('group', '=', 'game')->column('value,tips,title', 'name');
        return view('config/game', ['config' => $config]);
    }

    public function contract(): \support\Response
    {
        $config = Db::name('config')->where('group', '=', 'contract')->column('value,tips,title', 'name');
        return view('config/game', ['config' => $config]);
    }

    /**
     * 演示用户配置
     * 带 name 字段供视图遍历输出输入框名, 新增配置项无需改模板
     */
    public function demo(): \support\Response
    {
        $config = Db::name('config')->where('group', '=', 'demo')->order('id', 'asc')->column('value,tips,title,name', 'name');
        return view('config/demo', ['config' => $config]);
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
    public function set(): \support\Response
    {
        if (request()->isPost()) {
            $config = [];
            $post = request()->all();
            if (!empty($post['box_sell_price_multiple']) && $post['box_sell_price_multiple'] < 1) {
                return $this->error('盒子售价倍数不能小于1');
            }
            if (!empty($post['goods_recovery_ratio']) && $post['goods_recovery_ratio'] > 1) {
                return $this->error('饰品回收比例不能大于1');
            }
            if (!empty($post['usd_to_cny']) && $post['usd_to_cny'] < 1) {
                return $this->error('Ⓖ币转换比例不能小于1');
            }
//            if(!empty($post['first_recharge_ratio']) && $post['first_recharge_ratio'] > 1){
//                return $this->error('首充赠送比例不能大于1');
//            }

            $list = Config::select()->toArray();
            foreach ($list as $key => $value) {
                $name = $value['name'];
                if (isset($post[$name])) {
                    $option['id'] = $value['id'];
                    if ('array' == trim($value['type'])) {
                        $option['value'] = json_encode($post[$name], JSON_UNESCAPED_UNICODE);
                    } else {
                        $option['value'] = $post[$name];
                    }

                    $config[$key] = $option;
                }
            }
//
//            if (!empty($post['usd_to_cny']) && $post['usd_to_cny']) {
//                Db::query("update jk_pay_card set price=amount * {$post['usd_to_cny']}");
//            }
            if (!empty($post['first_recharge_ratio']) && $post['first_recharge_ratio']) {
                if ($post['first_recharge_ratio'] >= 1) {
                    return $this->error('首充赠送比例不能大于等于1');
                }
                if ($post['first_recharge_ratio'] < 0) {
                    return $this->error('首充赠送比例不能小于0');
                }
            }


            try {
                (new Config())->saveAll($config);
            } catch (\Throwable $th) {
                error_log_out($th);
                return $this->error($th->getMessage());
            }

            // 清理系统缓存
            $configList = Cache::get('config_list') ?: [];
            foreach ($configList as $item) {
                Cache::delete($item);
            }
        }
        return $this->success();
    }

    /**
     * 获取实时的 USD 兑换汇率，按 name 只更新对应币种的配置项（usd_rub / usd_eur / usd_brl）
     *
     * @return \support\Response
     */
    public function exchange_rate(): \support\Response
    {
        // 配置名 => [币种, 小数位]
        $rateMaps = [
            'usd_rub' => ['RUB', 2],
            'usd_eur' => ['EUR', 4],
            'usd_brl' => ['BRL', 4],
        ];
        $name = (string)input('name', '');
        if (!isset($rateMaps[$name])) {
            return $this->error('汇率配置项错误');
        }
        try {
            $response = \system\Http::get('https://open.er-api.com/v6/latest/USD');
            if (empty($response)) {
                return $this->error('获取汇率失败，请稍后重试');
            }

            $data = json_decode($response, true);
            $rates = $data['rates'] ?? [];
            if (empty($data) || ($data['result'] ?? '') !== 'success' || empty($rates)) {
                return $this->error('获取汇率失败，请稍后重试');
            }

            [$currency, $precision] = $rateMaps[$name];
            if (empty($rates[$currency])) {
                return $this->error('获取汇率失败，请稍后重试');
            }
            $rate = round((float)$rates[$currency], $precision);
            db('config')->where('name', $name)->update(['value' => $rate]);
            return $this->success('获取成功', null, [$name => $rate]);
        } catch (\Throwable $th) {
            error_log_out($th);
            return $this->error('获取汇率失败：' . $th->getMessage());
        }
    }
}
