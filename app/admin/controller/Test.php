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

use app\admin\service\AnchorService;
use app\admin\service\GoodsService;
use app\admin\service\SystemDailyNewspaperService;
use app\AdminController;
use app\common\ConstDefined\GoodsConst;
use app\common\model\box\Box as BoxModel;
use app\common\model\box\BoxGoods as BoxGoodsModel;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\user\User as UserModel;
use app\common\model\user\UserBusiness;
use app\common\service\Common;
use app\common\service\InviteService;
use app\common\service\V5Service;
use app\Constant\BattleConstant;
use app\Constant\GoodsConstant;
use DateTime;
use DateTimeZone;
use extend\util\Sqids;
use fast\Http;
use support\Log;
use think\facade\Cache;
use think\facade\Db;
use Webman\RedisQueue\Redis;

class Test extends AdminController
{
    public $noNeedAuth = ['*'];

    public function __construct()
    {
        parent::__construct();
    }


    public function test22()
    {
//        Db::name('')
//        $roll_id = 451;
        $data = [26, 27];
        foreach ($data as $v) {
            Db::execute('INSERT INTO jk_roll_copy1 SELECT * FROM jk_roll where id = ' . $v);
            Db::execute('INSERT INTO jk_roll_user_copy1 SELECT * FROM jk_roll_user where roll_id = ' . $v);
            Db::execute('INSERT INTO jk_roll_goods_copy1 SELECT * FROM jk_roll_goods where roll_id = ' . $v);
//        Db::execute('INSERT INTO jk_roll_copy1 SELECT * FROM jk_roll where id = '.$roll_id);
            self::autoOpen(['roll_id' => $v]);
        }
    }

    public static function getRollList($roll_id)
    {
        return Db::name('roll_user_copy1')->alias('ru')
            ->where('ru.roll_id', $roll_id)
            ->join('user u', 'u.id = ru.user_id')
            ->leftJoin('roll_goods rg', 'rg.id = ru.selected_goods_id')
            ->leftJoin('goods goods', 'goods.id=rg.goods_id')
            ->field('ru.user_id,u.type,ru.selected_goods_id,rg.goods_id,rg.id,goods.show_price')
            ->select()
            ->toArray();
    }

    public static function getRollInfo($roll_id)
    {
        return Db::name('roll_copy1')->where('id', $roll_id)->field('lottery_time,status,roll_name,is_show,lottery_nums,lottery_times')->find();
    }

    public static function getRollGoodsList($roll_id)
    {
        return Db::name('roll_goods_copy1')->alias('rg')
            ->join('goods goods', 'goods.id=rg.goods_id')
            ->where('roll_id', $roll_id)
            ->field('goods.id,goods.show_price,original_price,rg.id as rg_id')
            ->select()
            ->toArray();
    }

    public static function autoOpen(array $data)
    {
        $roll_info = self::getRollInfo($data['roll_id']);
        if (empty($roll_info)) {
//            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-检查数据是否存在', ['roll_id' => $data['roll_id']], 'mysql');
            return false;
        }

//        if ($roll_info['lottery_time'] > datetime()) {
//            $data_time = [
//                'lottery_time' => $roll_info['lottery_time'],
//                'datetime' => datetime(),
//            ];
//            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-检查开奖时间是否合理-不合理', $data_time, 'mysql');
//            return false;
//        }
//
//        if ($roll_info['status'] != 2 && $roll_info['status'] !== 4) {
//            $data_status = [
//                'status' => $roll_info['status']
//            ];
//            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-检查状态是否合理-不合理', $data_status, 'mysql');
//            return false;
//        }

        $roll_state = Db::name('roll_copy1')->where('id', $data['roll_id'])->update(['status' => 4, 'lottery_times' => time(), 'lottery_nums' => $roll_info['lottery_nums'] + 1]);


        if ($roll_info['is_show'] != 1) {
            $data_status = [
                'status' => $roll_info['status']
            ];
//            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-检查状态是否合理-不合理---状态为禁用', $data_status, 'mysql');
            return false;
        }
        if ($roll_info['lottery_times'] != 0 && time() - $roll_info['lottery_times'] < 10 && $roll_info['lottery_nums'] > 5) {
//            debugLog('AutoOpenRoom--重试次数', $data['roll_id'], 'roll房自动开奖-重试次数超过5次了', $roll_info, 'mysql');
            return false;
        }
//        $roll_obj = new RollService();
//        $roll_obj -> socketRoomEndNotice($data['roll_id']);
        $roll_user_list = self::getRollList($data['roll_id']);
        $roll_goods_list = self::getRollGoodsList($data['roll_id']);
        //选中商品提取
        $selected_goods_id_arr = array_column($roll_user_list, 'goods_id');

        //提取商品id数组
        $goods_arr = array_column($roll_goods_list, 'id');
        //将已经指定商品剔除出去
        $rand_goods_arr = array_diff($goods_arr, $selected_goods_id_arr);
        foreach ($goods_arr as $k => $v) {
            foreach ($selected_goods_id_arr as $kk => $vv) {
                if ($v == $vv) {
                    unset($goods_arr[$k]);
                    unset($selected_goods_id_arr[$kk]);
                }
            }
        }
        sort($goods_arr);
        $rand_goods_arr = $goods_arr;
        $goods_price_arr = array_column($roll_goods_list, 'show_price', 'id');
        $goods_origin_price_arr = array_column($roll_goods_list, 'original_price', 'id');
        try {
            $designated_winning = [];
            $user_bag = [];
            $message = [];

            //随机分配商品
            //将商品放入背包


            if (!empty($roll_user_list) && !empty($goods_price_arr)) {
                foreach ($roll_user_list as $k => $v) {
                    if ($v['selected_goods_id'] != 0) {
                        $designated_winning[] = [
                            'user_id'          => $v['user_id'],
                            'roll_id'          => $data['roll_id'],
                            'goods_id'         => $v['goods_id'],
                            'roll_goods_id'    => $v['id'],
                            'roll_goods_price' => $v['show_price'],
                        ];
                        $user_bag[] = [
                            'user_id'              => $v['user_id'],
                            'type'                 => 2,
                            'goods_id'             => $v['goods_id'],
                            'goods_price'          => $goods_price_arr[$v['goods_id']],
                            'relation_id'          => $data['roll_id'],
                            'goods_original_price' => $goods_origin_price_arr[$v['goods_id']],

                        ];
//                        UserBusiness::where('id', $v['user_id'])
//                                    ->inc('bag_amount', floatval($goods_price_arr[$v['goods_id']]))
//                                    ->update();
                        $goods_item = Db::name('goods')->where(['id' => $v['goods_id']])
                            ->field('name,image')
                            ->find();
//                        $message[] = [
//                            'user_id' => $v['user_id'],
//                            'text' => '您所在的Roll房：' . $roll_info['roll_name'] . '已经开奖,您获得了以下奖励' . $goods_item['name'],
//                            'image' => $goods_item['image'],
//                            'action' => 'details',
//                            'action_url' => $data['roll_id'],
//                        ];

                        $rg_goods_key = array_search($v['id'], array_column($roll_goods_list, 'rg_id'));
                        unset($roll_goods_list[$rg_goods_key]);
                        unset($roll_user_list[$k]);
                        $roll_goods_list = self::twodshuffle($roll_goods_list);
                    }
                }
            }

            if (!empty($roll_user_list) && !empty($rand_goods_arr)) {
                $roll_user_arr = array_column($roll_user_list, 'user_id');
                while (true) {
                    if (empty($roll_user_arr) || empty($rand_goods_arr)) {
                        break;
                    }

                    $user_id_key = array_rand($roll_user_arr);
                    $rand_key = array_rand($rand_goods_arr);
                    $search_item = list_search($roll_goods_list, ['id' => $rand_goods_arr[$rand_key]]);
                    $rg_goods_key = array_search($search_item['rg_id'], array_column($roll_goods_list, 'rg_id'));
                    $designated_winning[] = [
                        'user_id'          => $roll_user_arr[$user_id_key],
                        'roll_id'          => $data['roll_id'],
                        'goods_id'         => $rand_goods_arr[$rand_key],
                        'roll_goods_id'    => $search_item['rg_id'],
                        'roll_goods_price' => $goods_price_arr[$rand_goods_arr[$rand_key]],
                    ];
                    $user_bag[] = [
                        'user_id'              => $roll_user_arr[$user_id_key],
                        'type'                 => 2,
                        'goods_id'             => $rand_goods_arr[$rand_key],
                        'goods_price'          => $goods_price_arr[$rand_goods_arr[$rand_key]],
                        'relation_id'          => $data['roll_id'],
                        'goods_original_price' => $goods_origin_price_arr[$rand_goods_arr[$rand_key]],
                    ];
//                    UserBusiness::where('id', $roll_user_arr[$user_id_key])
//                                ->inc('bag_amount', floatval($goods_price_arr[$rand_goods_arr[$rand_key]]))
//                                ->update();
                    $goods_item = Db::name('goods')
                        ->where(['id' => $rand_goods_arr[$rand_key]])
                        ->field('name,image')
                        ->find();
//                    $message[] = [
//                        'user_id' => $roll_user_arr[$user_id_key],
//                        'text' => '您所在的Roll房：' . $roll_info['roll_name'] . '已经开奖,您获得了以下奖励' . $goods_item['name'],
//                        'image' => $goods_item['image'],
//                        'action' => 'details',
//                        'action_url' => $data['roll_id'],
//                    ];
                    unset($roll_user_arr[$user_id_key]);
                    unset($rand_goods_arr[$rand_key]);
                    unset($roll_goods_list[$rg_goods_key]);
                    $roll_goods_list = self::twodshuffle($roll_goods_list);
                }
            }

//            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-插入数据', [$designated_winning,$message,$user_bag], 'mysql');


            Db::name('roll_log_copy1')->limit(200)->insertAll($designated_winning);
//            Db ::name('sys_message_log') -> limit(200) -> insertAll($message);
//            Db ::name('user_bag') -> limit(200) -> insertAll($user_bag);
            Db::name('roll_copy1')->where('id', $data['roll_id'])->update(['status' => 3]);


//            $roll_obj = new RollService();
//            $roll_obj -> socketRoomEndNotice($data['roll_id']);
//            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-改变状态', [ 'status' => $roll_state], 'mysql');
        } catch (\Exception $e) {
            error_log_out($e);
//            debugLog('AutoOpenRoom开奖错误' , $data['roll_id'] , '',[$e->getLine(),$e->getMessage()],'mysql');
        }
    }

    public static function twodshuffle($array)
    {
        array_multisort($array, SORT_ASC);
        // Get array length
        $count = count($array);
        if ($count) {
            // Create a range of indicies
            $indi = range(0, $count - 1);
            // Randomize indicies array
            shuffle($indi);
            // Initialize new array
            $newarray = array($count);
            // Holds current index
            $i = 0;
            // Shuffle multidimensional array

            foreach ($indi as $index) {
                $newarray[$i] = $array[$index];
                $i++;
            }

            return $newarray;
        }
    }

    public function log()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $roll_id = input('roll_id', '');
            //$where = $this->buildSelectParams();

            $where = [];
            $all = \request()->all();
            if (!empty($all['user_id'])) {
                $where[] = ['log.user_id', '=', (int)$all['user_id']];
            }
            if (!empty($all['uid'])) {
                $userIds = UserModel::where('id', $all['uid'])->column('id');
                $where[] = ['log.user_id', 'in', $userIds];
            }

            if (!empty($roll_id)) {
                if (!is_numeric($roll_id)) {
                    return $this->error('盒子ID请输入数字');
                }
                $where[] = ['log.roll_id', '=', $roll_id];
            }


            $count = Db::name('roll_log_copy1')->alias('log')
                ->leftJoin('roll', 'log.roll_id = roll.id')
                ->leftJoin('goods', 'log.goods_id = goods.id')
                ->leftJoin('user', 'user.id = log.user_id')
                ->where('log.roll_id', 27)
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            $list = Db::name('roll_log_copy1')->alias('log')
                ->leftJoin('roll', 'log.roll_id = roll.id')
                ->leftJoin('goods', 'log.goods_id = goods.id')
                ->leftJoin('user', 'user.id = log.user_id')
                ->where($where)
                ->where('log.roll_id', 27)
                ->field(
                    'log.id,log.user_id,log.create_time,roll.roll_name,
                user.uid,user.nickname as user_name,goods.name as goods_name,goods.pay_price as pay_price'
                )
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/info/roll/test_roll',
            [
                'roll_id' => (int)input('roll_id') ?? '',
            ]
        );
    }

    public function test1()
    {
    }

    public function test2()
    {
        $v5 = new V5Service();
        $result = $v5->queryOnSaleItems('Souvenir MP5-SD | Lab Rats (Field-Tested)');
        return json($result);
    }

    public function test3()
    {
        $ser = new GoodsService();
        $result = $ser->updateNewItem();
        return json($result);
    }

    public function test4()
    {
        $arr = [
            ["https://community.cloudflare.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGJKz2lu_XuWbwcuyMESA4Fdl-4nnpU7iQA3-kKni_DtU4fe6Jv07IfTDDT_JkL4htLI7HCvmwE9z42_Vzov4ci2Wa1IgWMN3R7IMuxCm0oqwYUAZNBA/256x256", "匕首"],
            ["https://community.cloudflare.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGIGz3UqlXOLrxM-vMGmW8VNxu5Tg_13jRBnOnJrv8iZT4OegbJtqLP-FC3Svw-J5v-VhQDy9kSI0vTyOn5zyKCX4PERxSdEfHbJb9FmmxNy2ZLnn4gaMi91Nnn_9jHsY5idqtbkDAvYgqfHR3lrJMr00tJZQduHnE0op8sXf8A/256x256", "手套"],
            ["https://community.cloudflare.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGIGz3UqlXOLrxM-vMGmW8VNxu5Dx60noTyLyhMG1_B1c_M2tcvM4H-aWAGOV1fp3j-xsSyCmmFN262SAmNygdH-fZgd2DMd2TbQKtBLqwIXkZePltgKLi4tNyCj-2y1B8G81tLmfxnNi/256x256", "手枪"],
            ["https://community.cloudflare.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGIGz3UqlXOLrxM-vMGmW8VNxu5Dx60noTyLwlcK3wiFO0POlV6xoIfSsHW-f1dF-v-1mcCW6khUz_TzRnNigd3-SOg4lAsF1QOQN4xS4wdHnMu-0swaMjIxExSSoiyof6ih1o7FVGHIdVhw/256x256", "步枪"],
            ["https://community.cloudflare.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGIGz3UqlXOLrxM-vMGmW8VNxu5Dx60noTyLwiYbf_jdk7uW-V6V-Kf2cGFidxOp_pewnF3nhxEt0sGnSzN76dH3GOg9xC8FyEORftRe-x9PuYurq71bW3d8UnjK-0H0YSTpMGQ/256x256", "狙击步枪"],
            ["https://community.cloudflare.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGIGz3UqlXOLrxM-vMGmW8VNxu5Dx60noTyLzl4zv8x1I4M2peqF0H_6GDWuVwPxJt_NsSieMlxQ9vDO6lob-KT-Jbg8oW8R0TeALsxbql4K0Prjg5g3c2oJCyXn7jXkf73lq5O0GBfYm8rqX0V9pS7L6MA/256x256", "微型冲锋枪"],
            ["https://community.cloudflare.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGIGz3UqlXOLrxM-vMGmW8VNxu5Dx60noTyL8n5G3wiNK0P-vb_NSM-eSCTCvzOtyufRkASjllEoh4WTdy46rJHiWZldxC8FyReQO40Tsx9fiY7zj5QKI2NhAzCzgznQeELRnu4M/256x256", "霰弹枪"],
            ["https://community.cloudflare.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGIGz3UqlXOLrxM-vMGmW8VNxu5Dx60noTyL8zMK5wjFU0PmrcadiLP-BHVicyOl-pK9rS3jlxBhztznQmNmrIn-VbFcmW5ZyReZe5hi9m4e1MO7j4w2Mg91A02yg2QZ4bFj3/256x256", "机枪"],
            ["https://community.cloudflare.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGJai0ki7VeTHjMmuOHaC619h7dempU31SB76kYT09TBe7ubgO6ZvJKOWXjTJwuwm4uI_HHq2xk4l4mqDydqpcS_GZgImDMMmEbFf5g74zINC0qPtnw/256x256", "印花"],
            ["https://community.cloudflare.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGIa-2lmxU-LR0dnuNm6E8Vl45Iv181z1fh7lk6nn-Cxf7uCjbbZkJc-FD3WZwOBisa9qTnjhxBwk5D-Ano79cXnGbgYmDJJ2FO4MtxK-l9HnZb_h5Qba3d5N02yg2UOShGfb/256x256", "探员"],
            ["https://community.cloudflare.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGI6zwki4Uf_a0IWgIGjFtQQgu4z31VjyUk-hzMOu-3APtqX8a_U6c6SRW2TGlL4k5uI-TXzhxEUm6mqDzN2pcC6WZwR0A4wwG7BUDwUFHQ/256x256", "挂件"],
            ["https://community.steamstatic.com/economy/image/IzMF03bi9WpSBq-S-ekoE33L-iLqGFHVaU25ZzQNQcXdB2ozio1RrlIWFK3UfvMYB8UsvjiMXojflsZalyxSh31CIyHz2GZ-KuFpPsrTzBGp8bPUUyXwJm_ALCKKGF05HrQPMzrd-WHw5-qcRW6bQL5_RwhSLPdQpzBBOJiKbREjlNlc7Wa3m0tvEwMkZsxWfBbmnSxKNeh2YVg3sus/256x256", "涂鸦"],
            ["https://community.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGIijyEKzb_3d19nuN3mZ6kVKpNa6vgjlRByknJOw-CEK7KP_bPZrefPGVmSTk7py4bY8Tivlx0Vw4z_SzsHpLyyu3lGzoA/256x256", "音乐盒"],
            ["https://community.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGJai2l-lQ8ndwMWvJjSU6lp58YTg41vrRCLhl5jf_C5C983-P-ppd6fGXjeUl-wl5rU5HC3kx04j5DjTn9j6cHORawQnCsBzR-Bc4xbqjJS5YEDBxb_n/256x256", "武器箱"],
            ["https://community.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGJai2l-lQ8ndwMWvJjSU6lp58YTg41vrRCLhl5jf_C5C983-P-ppd6fGXjeUl-wl5rU5HC3kx04j5DjTn9j6cHORawQnCsBzR-Bc4xbqjJS5YEDBxb_n/256x256", "收藏品"],
            ["https://community.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGJG51EejH-XAwt61J3qc2kVi9ZfL_lboTVOkzsHkq3JY7PeqavNscanCVj7Elb4u5rhsGHrqxU8i4mmHwtyudn-fcEZ-XU9QO74G/256x256", "工具"],
            ["https://community.steamstatic.com/economy/image/i0CoZ81Ui0m-9KwlBY1L_18myuGuq1wfhWSaZgMttyVfPaERSR0Wqmu7LAocGJW3z0i4VeWb0N6uNnCftwYnpcjk603kSSL2n5viwiVU4_bgaqZrdaSQXGKVwrp34OBvF3ngxEx_5WTTydyhd36VOw9yApR4F7IPuw74zIOcnsryQw/256x256", "布章"],
        ];

        foreach ($arr as $a) {
            Db::name('goods_category')->where('name', $a[1])->update([
                'image'       => $a[0],
                'create_time' => datetime(),
            ]);
        }
    }

    public function test5()
    {
        $v5 = new V5Service();
        //$result = $v5->getItemPoolBasicData();

        $result = GoodsService::resetItem();
        return json($result);
    }

    public function test6()
    {
        $str = '红宝石-爪子刀（★） | 多普勒 (崭新出厂) Ruby-★ Karambit | Doppler (Factory New) Рубин-★ Керамбит | Волны (Прямо с завода) 匕首  崭新出厂  隐藏  ★ 红色  49489.99  https://buff.163.com/goods/42998?from=market#tab=selling&tag_ids=446958&page_num=1  https://market.fp.ps.netease.com/file/6865e3d4eefea8e7db915b3fWBovA1H306?fop=imageView/6/f/webp/q/75
蓝宝石-爪子刀（★） | 多普勒 (崭新出厂) Sapphire-★ Karambit | Doppler (Factory New) Сапфир-★ Керамбит | Волны (Прямо с завода)  匕首  崭新出厂  隐藏  ★ 红色  30000 https://buff.163.com/goods/42998?from=market#tab=selling&tag_ids=446968&page_num=1  https://market.fp.ps.netease.com/file/6865b9d3245640497cc1433a5SoG6v3J06?fop=imageView/6/f/webp/q/75
黑珍珠-爪子刀（★） | 多普勒 (崭新出厂) Black Pearl-★ Karambit | Doppler (Factory New)  Чёрный жемчуг-★ Керамбит | Волны (Прямо с завода) 匕首  崭新出厂  隐藏  ★ 红色  53999 https://buff.163.com/goods/42998?from=market#tab=selling&tag_ids=446956&page_num=1  https://market.fp.ps.netease.com/file/6865bd6b354578d206ec9107dAPijM5r06?fop=imageView/6/f/webp/q/75
绿宝石-蝴蝶刀（★） | 伽玛多普勒 (崭新出厂) Emerald-★ Butterfly Knife | Gamma Doppler (Factory New) Изумруд-★ Нож-бабочка | Гамма-волны (Прямо с завода)  匕首  崭新出厂  隐藏  ★ 绿色  51640 https://buff.163.com/goods/871747#tag_ids=10265678&page_num=1 https://market.fp.ps.netease.com/file/6865c93dfd72130b0e313ab8lbHviKhI06?fop=imageView/6/f/webp/q/75
红宝石-骷髅匕首（★） | 多普勒 (崭新出厂)  Ruby-★ Skeleton Knife | Doppler (Factory New) Рубин-★ Скелетный нож | Волны (Прямо с завода)  匕首  崭新出厂  隐藏  ★ 红色  14699.5 https://buff.163.com/goods/1115642#tag_ids=22738649&page_num=1  https://market.fp.ps.netease.com/file/68662be427aa715b14940d228uQ0U6BI06?fop=imageView/6/f/webp/q/75
黑珍珠-骷髅匕首（★） | 多普勒 (崭新出厂)  Black Pearl-★ Skeleton Knife | Doppler (Factory New)  Чёрный жемчуг-★ Скелетный нож | Волны (Прямо с завода)  匕首  崭新出厂  隐藏  ★ 红色  16100 https://buff.163.com/goods/1115642#tag_ids=22738652&page_num=1  https://market.fp.ps.netease.com/file/688f288ae4c6cd2f173b7303IBiAHusa06?fop=imageView/6/f/webp/q/75
绿宝石-蝴蝶刀（★） | 多普勒 (崭新出厂) Emerald-★ Butterfly Knife | Doppler (Factory New) Изумруд-★ Нож-бабочка | Волны (Прямо с завода)  匕首  崭新出厂  隐藏  ★ 红色  70000 https://buff.163.com/goods/42555#tag_ids=446823&page_num=1  https://market.fp.ps.netease.com/file/688f0c847572779b6b785cf9UrjQfwEh06?fop=imageView/6/f/webp/q/75
蓝宝石-蝴蝶刀（★） | 多普勒 (崭新出厂) Sapphire-★ Butterfly Knife | Doppler (Factory New)  Сапфир-★ Нож-бабочка | Волны (Прямо с завода) 匕首  崭新出厂  隐藏  ★ 红色  42888 https://buff.163.com/goods/42555#tag_ids=446830&page_num=1  https://market.fp.ps.netease.com/file/6868e711f8ce4292c5a32beasmwB3CKL06?fop=imageView/6/f/webp/q/75
黑珍珠-蝴蝶刀（★） | 多普勒 (崭新出厂) Black Pearl-★ Butterfly Knife | Doppler (Factory New) Чёрный жемчуг-★ Нож-бабочка | Волны (Прямо с завода)  匕首  崭新出厂  隐藏  ★ 红色  71000 https://buff.163.com/goods/42555#tag_ids=446822&page_num=1  https://market.fp.ps.netease.com/file/6865b428cd91861a2254b131irsTQH2P06?fop=imageView/6/f/webp/q/75
红宝石-锯齿爪刀（★） | 多普勒 (崭新出厂)  Ruby-★ Talon Knife | Doppler (Factory New)  Рубин-★ Коготь | Волны (Прямо с завода) 匕首  崭新出厂  隐藏  ★ 红色  18190 https://buff.163.com/goods/769500#tag_ids=2160327&page_num=1  https://market.fp.ps.netease.com/file/6865c4f21d543a8723b959e6PIDOZjjv06?fop=imageView/6/f/webp/q/75
蓝宝石-锯齿爪刀（★） | 多普勒 (崭新出厂)  Sapphire-★ Talon Knife | Doppler (Factory New)  Сапфир-★ Коготь | Волны (Прямо с завода)  匕首  崭新出厂  隐藏  ★ 红色  10590 https://buff.163.com/goods/769500#tag_ids=2310395&page_num=1  https://market.fp.ps.netease.com/file/6865be5902b8680898be2056oNe0ePms06?fop=imageView/6/f/webp/q/75
黑珍珠-锯齿爪刀（★） | 多普勒 (崭新出厂)  Black Pearl-★ Talon Knife | Doppler (Factory New) Чёрный жемчуг-★ Коготь | Волны (Прямо с завода) 匕首  崭新出厂  隐藏  ★ 红色  21999.5 https://buff.163.com/goods/769500#tag_ids=2154894&page_num=1  https://market.fp.ps.netease.com/file/6865fbbd8d7fdf883e53da48VqaR5PRz06?fop=imageView/6/f/webp/q/75
绿宝石-M9 刺刀（★） | 伽玛多普勒 (崭新出厂) Emerald-★ M9 Bayonet | Gamma Doppler (Factory New)  Изумруд-★ Штык-нож M9 | Гамма-волны (Прямо с завода)  匕首  崭新出厂  隐藏  ★ 绿色  43219.5 https://buff.163.com/goods/43104#tag_ids=447255&page_num=1  https://market.fp.ps.netease.com/file/6865d22e39aaf0b559965d9aCL803XTx06?fop=imageView/6/f/webp/q/75';
        $arr = explode("\n", $str);
        $color = array_flip(GoodsConst::getColorText());
        $color['绿色'] = 4;
        $data = [];
        foreach ($arr as $a) {
            $item = explode(')', $a);
            $temp = [];
            $temp['name'] = $item[0] . ')';
            $temp['market_hash_name'] = $item[1] . ')';
            $temp['name_ru'] = $item[2] . ')';
            //dump($item);
            $attr = explode(' ', $item[3]);
            $attr = array_values(array_filter($attr));

            $temp['pay_price'] = $attr[5];
            $temp['original_price'] = bcdiv($temp['pay_price'], '6.8', 2);
            $temp['show_price'] = bcmul($temp['original_price'], '1.2', 2);
            $temp['image'] = $attr[7];
            $temp['origin_image'] = '';
            $temp['exterior'] = 1;
            $temp['category_id'] = 18;
            $temp['rarity'] = 3;
            $temp['quality'] = 5;
            $temp['color'] = $color[$attr[4]] ?: '';

            $data[] = $temp;
        }

        //dump($data);
        Db::name('goods')->insertAll($data);
        //dump(db()->getLastSql());
        return json($data);
    }

    public function test7()
    {
        $order = [
            'user_id'  => 100868,
            'amount'   => 100,
            'order_no' => '123123'
        ];
        InviteService::recharge($order['user_id'], $order['amount'], $order['order_no']);
    }

    public function test8()
    {
        $levels = Db::name('recharge_level')
            ->where('is_show', 1)
            ->where('status', 1)
            ->order('accumulate_num', 'desc')
            ->column('decr', 'accumulate_num');
        $userIds = [];
        foreach ($levels as $score => $decr) {
            $currentUserIds = Db::name('user_business')->where('level_score', '>', $score)->where('id', 'not in', $userIds)->column('id');
            if ($currentUserIds) {
                Db::name('user_business')
                    ->where('id', 'in', $currentUserIds)
                    ->update([
                        'level_score' => Db::raw("CASE WHEN level_score >= $decr THEN level_score - $decr ELSE 0 END")
                    ]);
                $userIds += $currentUserIds;
            }
        }
    }

    public function test9()
    {
        $user_id = 100237;
        UserBusiness::check_recharge_free_box($user_id);
    }

    public function test10()
    {
        $anchorIds = Db::name('user')->where('type', '=', 2)->column('id');
        if (count($anchorIds)) {
            foreach ($anchorIds as $anchorId) {
                $userIds = Db::name('invite')->where('user_id', $anchorId)->column('sub_user_id');
                if (count($userIds)) {
                    foreach ($userIds as $item) {
                        $data = ['anchor_id' => $anchorId, 'user_id' => $item,];
                        mq_sync_publish(
                            \process\workbunny\rabbitmq\AutoAnchorDayStatisticsBuilderDelayed::instance(),
                            json_encode($data),
                            ['user_id' => 0, 'action' => 'auto_anchor_day_statistics'],
                            ['x-delay' => 500]
                        );
                    }
                }
            }
        }
    }

    public function test11()
    {
        $data = ['anchor_id' => 101711, 'user_id' => 101967,];
        AnchorService::autoAnchorDayStatistics($data);
    }

    public function test12()
    {
        $json = '{"id":241,"order_no":"202610171645414377","trade_no":"","user_id":100237,"method_id":2,"network_id":null,"giftcard_item_id":null,"pay_amount":"200.000000","currency_code":null,"currency_symbol":null,"currency_rate":null,"amount":"200.000000","extra_amount":null,"is_reorder":1,"promocode":"vip888","status":3,"pay_address":null,"created_at":"2026-10-17 16:45:41","paid_at":null,"reorder_admin":null,"reorder_at":null}';
        $amount = UserBusiness::getPromoCodeAmount('', json_decode($json, true));

        return $amount;
    }

    public function test13()
    {
        $fromList = \app\common\ConstDefined\UserBusinessConst::getFromList(null, 'zh');
        return json($fromList);
    }

    public function test14()
    {
        //$url = 'https://api.coingecko.com/api/v3/simple/price?ids=tron,solana,gram&vs_currencies=usd';
        //$url = 'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.json';

        $rate = cache('crypto_exchange_rate_usd');
        if (!$rate) {
            $url = 'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.json';
            $rate = Http::get($url);
            cache('crypto_exchange_rate_usd', $rate, 3600);
        }
        $rate = json_decode($rate, true);
        $rate = $rate['usd'] ?? [];

        $network = Db::name('payx_network')->where('network_code = network_type')->select();
        foreach ($network as $item) {
            $code = strtolower($item['network_code']);
            if (isset($rate[$code])) {
                Db::name('payx_network')->where('id', $item['id'])
                    ->update([
                        'rate'              => 1 / $rate[$code],
                        'min_amount_crypto' => $item['min_amount_usd'] / $rate[$code],
                    ]);
            }
        }
    }

    public function test15()
    {
        $start = microtime(true);
        GoodsService::updateAllGoodsPrice();
        $end = microtime(true);
        return json(['start' => $start, 'end' => $end, 'time' => $end - $start]);
    }

    public function test16()
    {
        $goodsId = GoodsModel::where('status', GoodsConstant::STATUS_ON)
            ->where('is_price_change', GoodsConstant::PRICE_CHANGE_YES)
            ->column('id');
        //dump($goodsId);
        //return json($goodsId);
        $boxId = BoxGoodsModel::where('goods_id', 'in', $goodsId)->column('box_id');
        $boxId = array_unique($boxId);
        dump($boxId);
        BoxModel::where('id', 'in', $boxId)->update(['is_price_change' => 1]);
    }

    public function test17()
    {
        mq_sync_publish(
            \process\workbunny\rabbitmq\SendToPromotion::instance(),
            json_encode([
                'queue' => 'stats_operation_accumulate',
                'param' => [
                    'channel_code' => 'gift9s',
                    'date'         => '2026-10-30',
                    'amount'       => 600,
                    'count'        => 1,
                ]
            ]),
            ['user_id' => 0, 'action' => 'stats']
        );
    }

    public function test18()
    {
        $user_id = 100237;

        $login = ['user_id' => $user_id, 'date' => date('Y-m-d')];
        Db::name('user_login')->where($login)->count() == 0 &&
        Db::name('user_login')->insert($login, true);

        $amount = '100.000010';
        return floatval($amount);
    }

    public function test19()
    {
        $params['timestamp'] = datetime();


// 直接使用 UTC+5 偏移量
        $now = new DateTime('now', new DateTimeZone('+08:00'));

        $params['+5'] = $now->format('Y-m-d H:i:s');


        return json($params);
        $date = datetime(strtotime('-1day'), 'Y-m-d');
        $rs = SystemDailyNewspaperService::fetchClarityTraffic($date);
        dump($rs);
        debugLog('SystemDailyNewspaperService::fetchClarityTraffic', '', '', $rs);
        return $rs;
    }

    public function test20()
    {
        $date = datetime(strtotime('-1day'), 'Y-m-d');
        $dateStart = $date . ' 00:00:00';
        $dateEnd = $date . ' 23:59:59';

        // 对战统计（仅普通用户，且只统计已结束的房间；进行中/等待加入/对战失败的不计入）
        $battleConsumer = Db::name('battles_user')->alias('bu')
            ->join('user u', 'u.id = bu.user_id AND u.type = 1')
            ->join('battle b', 'b.id = bu.battles_id AND b.status = ' . BattleConstant::STATUS_ENDED)
            ->whereTime('bu.create_time', 'between', [$dateStart, $dateEnd])
            ->count('DISTINCT bu.user_id');

        dump(db()->getLastSql());
    }

    public function test21()
    {
        //Redis::send('gift_test2', ['time' => datetime()]);

        $userId = 1;
        mq_sync_publish(
            \process\workbunny\rabbitmq\AutoCheckRecoveryOrderBuilderDelayed::instance(),
            json_encode([
                'user_id'  => $userId,
                'order_no' => [
                    'R261106031220214981'
                ]
            ], JSON_UNESCAPED_UNICODE),
            ['user_id' => $userId, 'action' => 'AutoCheckRecoveryOrder'],
            ['x-delay' => 1000]
        );
    }

    public function test23()
    {
        $msg = '{"queue":"promotion_recharge_settle","param":{"channel_code":"9wyprq","agent_id":47,"date":"2026-11-08","amount":100}}';
        $msg = '{"queue":"stats_operation_accumulate","param":{"channel_code":"9wyprq","agent_id":48,"date":"2026-11-08","paid":1}}';
        $msg = '{"queue":"promotion_recharge_settle","param":{"channel_code":"9wyprq","agent_id":48,"date":"2026-11-08","amount":1000}}';
        $data = json_decode($msg, true);
        $redis = redis();
        $redis->rPush(
            'queue:' . $data['queue'],
            json_encode($data['param'], JSON_UNESCAPED_UNICODE)
        );
    }

    public function test24()
    {
        $str = '9xr3y4	102969	52up
r2hxrt	102348	52up
		52up
		52up
		52up
gt5tg6	102392	75ra
		75ra
		75ra
		75ra
		75ra
6mubbu	102385	d0n6
um8yrn	102976	d0n6
t9xe24	102427	d0n6
		d0n6
		d0n6
p4sjz3	102958	f0dj
Kirpich	102607	f0dj
		f0dj
		f0dj
		f0dj
4pt3dc	102705	spqb
26rb3g	102675	spqb
9cghss	102577	spqb
98wzgz	102434	spqb
a5aydj	102989	spqb
9wyprq	103237	spqb
		spqb
km5ztm	102928	810r
t89wcq	102766	810r
rgdnzg	102470	810r
d7dgzk	102444	810r
		810r
		810r
		810r
w98p5e	102784	fxdj
vy6m28	102310	fxdj
twctvs	102592	fxdj
y86d34	102695	fxdj
		fxdj
2c5wkk	102660	cn90
mcud68	102618	cn90
2tp6v6	102390	cn90
		cn90
		cn90';
        $str = '
j5p2td	102766	810r
';
        $str = '
t37ukk	103141	fxdj
';
        foreach (explode("\n", $str) as $item) {
            //dump($item);
            $item = explode("\t", trim($item));
            //dump($item);
            if (count($item) != 3) {
                continue;
            }

            $oldCode = $item[0];
            $user_id = $item[1];
            $newCode = $item[2];
            if (Db::connect('csgo_stats')->name('promotion_agent')->where('id', $user_id)->count() == 0) {
                Db::connect('csgo_stats')->name('promotion_agent')->insert([
                    'id'         => $user_id,
                    'user_id'    => $user_id,
                    'code'       => $newCode,
                    'level'      => 1,
                    'created_at' => datetime()
                ]);
            }

            $data = [
                'agent_id'     => $user_id,
                'channel_code' => $newCode,
            ];
            Db::name('user')->where('channel_code', $oldCode)->update($data);

            Db::name('user')->where($data)->where('id', '<>', $user_id)->where('parent_id', 0)->update(['parent_id' => $user_id]);
            Db::name('user')->where('id', $user_id)->update($data);
        }
    }

    public function test25()
    {
        $ids = Db::name('user')->column('id');
        foreach ($ids as $id) {
            Db::name('user')->where('id', $id)->update(['invite_code' => $this->createCode($id)]);
        }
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
        $sqids = new Sqids(self::INVITE_CODE_ALPHABET, 6);
        return $sqids->encode([(int)$user_id]);
    }

    /**
     * 修复渠道用户的 agent_id：查出有渠道码、有上级，但 agent_id 是无效小值（>0 且 <1000，如 1）的用户，
     * 若其上级用户没有上级（parent_id=0，上级本身即为代理），则把上级用户ID 写入该用户的 agent_id
     */
    public function test26()
    {
        $user = [
            102487,
            102802,
            102377,
            102684,
            103083,
            102557,
            102742,
            102522,
            102526,
            102491,
            102359,
            102436
        ];

        $list = Db::name('user')
            //->where('channel_code', '<>', '')
            ->where('parent_id', '>', 0)
            ->where('id', 'in', $user)
            ->where('agent_id', '<', 10)
            ->field('id,channel_code,parent_id,agent_id')
            ->select()
            ->toArray();

        dump($list);

        $data = [];
        foreach ($list as $item) {
            //Db::name('user')->where('id', $item['id'])->update(['agent_id' => $item['id']]);
            // 上级还有上级时不在本次范围内处理，避免把非代理用户认作代理
            $agent = Db::name('user')->where('id', $item['parent_id'])->where('parent_id', 0)->field('id,channel_code')->find();
            if (empty($agent)) {
                continue;
            }

            $data[] = [
                'user_id'          => $item['id'],
                'old_agent'        => $item['agent_id'],
                'new_agent'        => $agent['id'],
                'new_channel_code' => $agent['channel_code'],
                'parent_id'        => $item['parent_id'],
            ];
        }

        // 默认只返回待修复明细，确认无误后再放开实际更新
        if (request()->get('run')) {
            foreach ($data as $v) {
                Db::name('user')->where('id', $v['user_id'])
                    ->update(['agent_id' => $v['new_agent'], 'channel_code' => $v['new_channel_code']]);
            }
        }

        return json(['total' => count($list), 'fix_nums' => count($data), 'data' => $data]);
    }

    public function test27()
    {
        // 按 id 分块查询 + 分块写入，避免全表载入内存导致 memory_limit 耗尽
        // (不用 cursor: 未缓冲游标遍历中在同一连接写入会打断结果集)
        $batchSize = 500;
        $total = 0;
        $lastId = 0;

        while (true) {
            $goods = Db::name('goods')->alias('g')
                ->leftJoin('goods_category c', 'c.id = g.category_id')
                //->where('c.status', 1)
                ->where('g.id', '>', $lastId)
                ->field('g.id,g.market_hash_name,g.name,name_ru')
                ->order('g.id', 'asc')
                ->limit($batchSize)
                ->select()->toArray();

            if (empty($goods)) {
                break;
            }

            $batch = [];
            foreach ($goods as $good) {
                $lastId = (int)$good['id'];
                $batch[] = [
                    'id'        => $good['id'],
                    //'market_hash_name' => $good['market_hash_name'],
                    'name_json' => json_encode([
                        //'zh' => $good['name'],
                        //'en' => $good['market_hash_name'],
                        'ru' => $good['name_ru'],
                    ])
                ];
            }

            //Db::name('goods_name')->insertAll($batch);

            $total += count($batch);

            if (count($goods) < $batchSize) {
                break;
            }
        }

        return $total;
    }

    /**
     * 回填对战箱子 approximate_id：
     * en 名称与普通箱子(play_type=1)相同的对战箱子(play_type=3)，将普通箱子 id 写入其 approximate_id。
     * 同名普通箱子有多个时优先取上架(status=1)，其次取 id 最小
     */
    public function test28()
    {
        $getEn = function ($name_json) {
            return trim((string)(json_decode((string)$name_json, true)['en'] ?? ''));
        };

        // 普通箱子按 en 名称建映射（同名时选优）
        $map = [];
        $ambiguity = [];
        $normals = Db::name('box')->where('play_type', 1)->field('id,name_json,status')->select()->toArray();
        foreach ($normals as $box) {
            $en = $getEn($box['name_json']);
            if ($en === '') {
                continue;
            }
            if (isset($map[$en])) {
                $ambiguity[$en][] = $box['id'];
                $old = $map[$en];
                // 优先上架，其次 id 最小
                if (!(($old['status'] == 1 && $box['status'] != 1) || ($old['status'] == $box['status'] && $old['id'] < $box['id']))) {
                    $map[$en] = $box;
                }
                continue;
            }
            $map[$en] = $box;
        }

        $battles = Db::name('box')->where('play_type', 3)->field('id,name_json,approximate_id')->select()->toArray();
        $data = [];
        $unmatched = [];
        foreach ($battles as $battle) {
            $en = $getEn($battle['name_json']);
            if (!isset($map[$en])) {
                if ($en !== '') {
                    $unmatched[] = ['id' => $battle['id'], 'en' => $en];
                }
                continue;
            }
            $normalId = (int)$map[$en]['id'];
            if ((int)$battle['approximate_id'] === $normalId) {
                continue;
            }
            $data[] = [
                'battle_id'          => $battle['id'],
                'en'                 => $en,
                'normal_id'          => $normalId,
                'old_approximate_id' => $battle['approximate_id'],
            ];
        }

        // 默认只返回待修复明细，确认无误后带 run 参数执行更新
        if (request()->get('run')) {
            foreach ($data as $v) {
                Db::name('box')->where('id', $v['battle_id'])->update(['approximate_id' => $v['normal_id']]);
            }
        }

        return json([
            'fix_nums'  => count($data),
            'data'      => $data,
            'unmatched' => $unmatched,
            'ambiguity' => $ambiguity,
        ]);
    }

    /**
     * 回填下级用户 agent_id：
     * parent_id>0 且 agent_id=0 的用户，将其 agent_id 更新为上级用户的 agent_id。
     * 上级 agent_id 仍为 0（含上级为代理用户自身）或上级不存在时跳过并输出。
     */
    public function test29()
    {
        $rows = Db::name('user')
            ->where('parent_id', '>', 0)
            ->where('agent_id', 0)
            ->field('id,parent_id,agent_id')
            ->select()
            ->toArray();

        $parentIds = array_unique(array_column($rows, 'parent_id'));
        $parents = empty($parentIds) ? [] : Db::name('user')
            ->whereIn('id', $parentIds)
            ->column('agent_id', 'id');

        $data = $skipped = [];
        foreach ($rows as $v) {
            $agentId = (int)($parents[$v['parent_id']] ?? 0);
            if ($agentId <= 0) {
                $skipped[] = ['user_id' => $v['id'], 'parent_id' => $v['parent_id'], 'reason' => isset($parents[$v['parent_id']]) ? 'parent agent_id=0' : 'parent not found'];
                continue;
            }
            $data[] = ['user_id' => $v['id'], 'parent_id' => $v['parent_id'], 'agent_id' => $agentId];
        }

        // 默认只返回待修复明细，确认无误后带 run 参数执行更新
        if (request()->get('run')) {
            foreach ($data as $v) {
                Db::name('user')->where('id', $v['user_id'])->update(['agent_id' => $v['agent_id']]);
            }
        }

        return json([
            'fix_nums' => count($data),
            'data'     => $data,
            'skipped'  => $skipped,
        ]);
    }

    public function test30()
    {
        $order_no = input('order_no');
        cache('goodsOrder:' . $order_no, 1796212800, 1796212800 - time());
        Db::name('payx_order')->where('order_no', $order_no)->update(['status' => 4]);
        return json(['code' => 0, 'msg' => cache('goodsOrder:' . $order_no)]);
    }

    /**
     * 将 103694 的所有层级下级用户（沿 parent_id 递归）的 agent_id 置为 103694、channel_code 置为 810r
     * 默认只预览，带 ?run=1 执行更新
     */
    public function test31()
    {
        $now = datetime();
        $userId = 105316;
        $channelCode = 'd0n6';
        try {
            Db::connect('csgo_stats')->name('promotion_agent')
                ->insert(['id' => $userId, 'user_id' => $userId, 'code' => $channelCode, 'level' => 1, 'created_at' => $now]);
        } catch (\Exception $e) {
        }

        // 逐层向下收集全部后代用户ID，array_diff 防止数据异常出现环状引用时死循环
        $ids = [];
        $frontier = [$userId];
        while (!empty($frontier)) {
            $children = Db::name('user')->whereIn('parent_id', $frontier)->column('id');
            $frontier = array_values(array_diff($children, $ids, [$userId]));
            $ids = array_merge($ids, $frontier);
        }

        $rows = empty($ids) ? [] : array_map(function ($v) use ($userId, $channelCode) {
            $v['agent_id'] = (int)$v['agent_id'];
            $v['to_agent_id'] = $userId;
            $v['to_channel_code'] = $channelCode;
            return $v;
        }, Db::name('user')->whereIn('id', $ids)->field('id,parent_id,agent_id,channel_code')->select()->toArray());

        if (request()->get('run')) {
            foreach (array_chunk($ids, 500) as $chunk) {
                Db::name('user')->whereIn('id', $chunk)->update(['agent_id' => $userId, 'channel_code' => $channelCode]);
            }
        }

        return json([
            'nums' => count($rows),
            'data' => $rows,
        ]);
    }

    /**
     * 重新统计所有已结束（status=3）Roll 房的实际发放 stats_value
     * 口径与开奖时一致：中奖记录中普通用户（user.type=1）的 roll_goods_price 合计，不含主播、机器人
     * 默认只预览与当前值的差异，带 ?run=1 执行更新
     */
    public function test32()
    {
        // 每个 Roll 房普通用户的中奖金额合计
        $sumRows = Db::name('roll_log')->alias('rl')
            ->join('user u', 'u.id = rl.user_id AND u.type = 1')
            ->field('rl.roll_id, ROUND(SUM(rl.roll_goods_price), 2) AS s')
            ->group('rl.roll_id')
            ->select()
            ->toArray();
        $sums = array_column($sumRows, 's', 'roll_id');

        // 已结束房间全集，无普通用户中奖记录的按 0 计
        $finished = Db::name('roll')->where('status', 3)->column('stats_value', 'id');

        $data = [];
        foreach ($finished as $rollId => $current) {
            $actual = (float)($sums[$rollId] ?? 0);
            if (abs($actual - (float)$current) > 0.001) {
                $data[] = ['roll_id' => $rollId, 'old' => $current, 'new' => $actual];
            }
        }

        if (request()->get('run')) {
            foreach ($data as $v) {
                Db::name('roll')->where('id', $v['roll_id'])->update(['stats_value' => $v['new']]);
            }
        }

        return json([
            'finished_nums' => count($finished),
            'fix_nums'      => count($data),
            'data'          => $data,
        ]);
    }

    public function test33()
    {
        $userId = 104773;
        $channelCode = 'spqb';
        $now = datetime();
        //GoodsService::pushAutoSyncTask();
        Db::connect('csgo_stats')->name('promotion_agent')
            ->insert([
                'id'         => $userId,
                'user_id'    => $userId,
                'code'       => $channelCode,
                'level'      => 1,
                'created_at' => $now
            ]);

        dump(db()->getLastSql());
    }

    public function test34()
    {
        $user = Db::name('user_business')->where('bag_amount', '>', 0)->select();
        foreach ($user as $u) {
            UserBusiness::refreshBagAmount($u['id']);
        }
    }

        public function test35()
        {
            // 导出 $start ~ $end 每日流水：注册、登录、充值、提货及开箱/对战/合约/升级参与人数
            // 口径：均仅普通用户(type=1)，充值按支付时间归日；取回按申请日归日，比日报(仅 status=3)多计入发货待结算(12)
            $start = date('Y-11-01');
            $end   = date('Y-11-30');
            $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');

            // 注册数：按注册时间归日
            $registerRows = Db::name('user')
                ->where('type', 1)
                ->whereBetween('join_time', [$start . ' 00:00:00', $end . ' 23:59:59'])
                ->field('DATE(join_time) AS d, COUNT(*) AS c')
                ->group('d')
                ->select()
                ->toArray();
            $registerRows = array_column($registerRows, 'c', 'd');

            // 登录人数：以用户最后登录时间(login_time)归日；同一用户多次登录只计入最后一次那天
            $loginRows = Db::name('user')
                ->where('type', 1)
                ->whereBetween('login_time', [$start . ' 00:00:00', $end . ' 23:59:59'])
                ->field('DATE(login_time) AS d, COUNT(*) AS c')
                ->group('d')
                ->select()
                ->toArray();
            $loginRows = array_column($loginRows, 'c', 'd');

            // 充值：成功单按日聚合出 人数/笔数/金额；新用户充值数 = 当日注册且当日充值的人数
            $rechargeRows = Db::query(
                "SELECT DATE(IFNULL(o.paid_at, o.created_at)) AS d,"
                . " COUNT(DISTINCT o.user_id) AS persons,"
                . " COUNT(*) AS cnt,"
                . " IFNULL(SUM(o.amount), 0) AS amt,"
                . " COUNT(DISTINCT CASE WHEN DATE(u.join_time) = DATE(IFNULL(o.paid_at, o.created_at)) THEN o.user_id END) AS new_persons"
                . " FROM `{$prefix}payx_order` o"
                . " JOIN `{$prefix}user` u ON u.id = o.user_id AND u.type = 1"
                . " WHERE o.status = 1 AND IFNULL(o.paid_at, o.created_at) BETWEEN ? AND ?"
                . " GROUP BY d",
                [$start . ' 00:00:00', $end . ' 23:59:59']
            );
            $recharge = array_column($rechargeRows, null, 'd');

            // 提货金额：已取回(3)与发货待结算(12)单按申请日聚合
            $retrieveRows = Db::query(
                "SELECT DATE(gr.create_time) AS d, IFNULL(SUM(gr.recovery_price), 0) AS amt"
                . " FROM `{$prefix}goods_recovery` gr"
                . " JOIN `{$prefix}user` u ON u.id = gr.user_id AND u.type = 1"
                . " WHERE gr.status IN (3, 12) AND DATE(gr.create_time) BETWEEN ? AND ?"
                . " GROUP BY d",
                [$start, $end]
            );
            $retrieve = array_column($retrieveRows, null, 'd');

            // 参与明细（日-用户去重）：口径同 ActivityDailyStatisticsService，开箱/合约/升级按流水时间归日，对战只统计已结束房间
            $activitySqls = [
                'box'      => "SELECT DISTINCT DATE(o.create_time) AS d, o.user_id"
                    . " FROM `{$prefix}box_order` o"
                    . " JOIN `{$prefix}user` u ON u.id = o.user_id AND u.type = 1"
                    . " WHERE o.create_time BETWEEN ? AND ?",
                'battle'   => "SELECT DISTINCT DATE(bu.create_time) AS d, bu.user_id"
                    . " FROM `{$prefix}battles_user` bu"
                    . " JOIN `{$prefix}user` u ON u.id = bu.user_id AND u.type = 1"
                    . " JOIN `{$prefix}battle` b ON b.id = bu.battles_id AND b.status = " . BattleConstant::STATUS_ENDED
                    . " WHERE bu.create_time BETWEEN ? AND ?",
                'contract' => "SELECT DISTINCT DATE(cl.created_at) AS d, cl.user_id"
                    . " FROM `{$prefix}contract_log` cl"
                    . " JOIN `{$prefix}user` u ON u.id = cl.user_id AND u.type = 1"
                    . " WHERE cl.created_at BETWEEN ? AND ?",
                'upgrade'  => "SELECT DISTINCT DATE(ul.created_at) AS d, ul.user_id"
                    . " FROM `{$prefix}upgrade_log` ul"
                    . " JOIN `{$prefix}user` u ON u.id = ul.user_id AND u.type = 1"
                    . " WHERE ul.created_at BETWEEN ? AND ?",
            ];
            $activityPersons = $gameUsers = [];
            foreach ($activitySqls as $type => $sql) {
                foreach (Db::query($sql, [$start . ' 00:00:00', $end . ' 23:59:59']) as $row) {
                    $activityPersons[$type][$row['d']][] = $row['user_id'];
                    // 游戏人数：同一玩家当天玩了多种玩法只计一次
                    $gameUsers[$row['d']][$row['user_id']] = 1;
                }
            }

            $title = ['时间', '注册数', '登录人数', '充值人数', '新用户充值数', '充值笔数', '充值金额', '提货金额', '开箱人数', '对战人数', '合约人数', '升级人数', '游戏人数'];

            $dir              = BASE_PATH . '/runtime';
            $file_name_prefix = 'daily_flow_export-';
            Common::clearHistoryExportFile($dir, $file_name_prefix);
            $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
            $myfile    = fopen($file_name, 'w');
            fwrite($myfile, "\xEF\xBB\xBF");
            fwrite($myfile, implode(',', $title) . PHP_EOL);

            for ($day = $start; $day <= $end; $day = date('Y-m-d', strtotime($day . ' +1 day'))) {
                $data = [
                    '`' . $day,
                    (int)($registerRows[$day] ?? 0),
                    (int)($loginRows[$day] ?? 0),
                    (int)($recharge[$day]['persons'] ?? 0),
                    (int)($recharge[$day]['new_persons'] ?? 0),
                    (int)($recharge[$day]['cnt'] ?? 0),
                    number_format((float)($recharge[$day]['amt'] ?? 0), 2, '.', ''),
                    number_format((float)($retrieve[$day]['amt'] ?? 0), 2, '.', ''),
                    count($activityPersons['box'][$day] ?? []),
                    count($activityPersons['battle'][$day] ?? []),
                    count($activityPersons['contract'][$day] ?? []),
                    count($activityPersons['upgrade'][$day] ?? []),
                    count($gameUsers[$day] ?? []),
                ];
                fwrite($myfile, implode(',', $data) . PHP_EOL);
            }

            fclose($myfile);
            return response()->download($file_name, '每日流水统计_' . $start . '_' . $end . '.csv');
        }
}
