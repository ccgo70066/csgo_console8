<?php

declare(strict_types=1);

namespace app\common\service;

use app\admin\service\RollService;
use app\common\ConstDefined\UserBagConst;
use app\common\ConstDefined\UserBusinessConst;
use app\common\model\user\UserBusiness;
use think\facade\Db;

use function fast\e;

class AutoRoomOpen
{
    public static function getRollList($roll_id)
    {
        return Db::name('roll_user')->alias('ru')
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
        return Db::name('roll')
            ->where('id', $roll_id)
            ->field('lottery_time,status,roll_name,is_show,lottery_nums,lottery_times')
            ->find();
    }

    public static function getRollGoodsList($roll_id)
    {
        return Db::name('roll_goods')->alias('rg')
            ->join('goods goods', 'goods.id=rg.goods_id')
            ->where('roll_id', $roll_id)
            ->field('goods.id,goods.show_price,rg.goods_color,original_price,rg.id as rg_id,goods.is_jkb')
            ->select()
            ->toArray();
    }

    public static function autoOpen(array $data)
    {
        $roll_info = self::getRollInfo($data['roll_id']);
        if (empty($roll_info)) {
            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-检查数据是否存在', ['roll_id' => $data['roll_id']], 'mysql');
            return false;
        }

        if ($roll_info['lottery_time'] > datetime()) {
            $data_time = [
                'lottery_time' => $roll_info['lottery_time'],
                'datetime'     => datetime(),
            ];
            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-检查开奖时间是否合理-不合理', $data_time, 'mysql');
            return false;
        }

        if ($roll_info['status'] != 2 && $roll_info['status'] != 4) {
            $data_status = [
                'status' => $roll_info['status']
            ];
            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-检查状态是否合理-不合理', $data_status, 'mysql');
            return false;
        }

        if ($roll_info['is_show'] != 1) {
            $data_status = [
                'status' => $roll_info['status']
            ];
            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-检查状态是否合理-不合理---状态为禁用', $data_status, 'mysql');
            return false;
        }
        if (redis()->get('roll_opening:' . $data['roll_id'])) {
            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-已经在开奖', [], 'mysql');
            return false;
        }
        Db::name('roll')->where('id', $data['roll_id'])
            ->update([
                    'lottery_times' => time(),
                    'lottery_nums'  => $roll_info['lottery_nums'] + 1
                ]
            );
//        $rollService = new RollService();
//        $rollService->socketRoomEndNotice($data['roll_id']);

        $roll_user_list = self::getRollList($data['roll_id']);
        $roll_goods_list = self::getRollGoodsList($data['roll_id']);
        //选中商品提取
        $selected_goods_id_arr = array_column($roll_user_list, 'goods_id');

        //提取商品id数组
        $goods_arr = array_column($roll_goods_list, 'id');
        //将已经指定商品剔除出去
//        $rand_goods_arr = array_diff($goods_arr, $selected_goods_id_arr);
        foreach ($goods_arr as $k => $v) {
            foreach ($selected_goods_id_arr as $kk => $vv) {
                if ($v == $vv) {
                    unset($goods_arr[$k]);
                    unset($selected_goods_id_arr[$kk]);
                    break;
                }
            }
        }
        sort($goods_arr);
        $rand_goods_arr = $goods_arr;
        $goods_price_arr = array_column($roll_goods_list, 'show_price', 'id');
        $goods_origin_price_arr = array_column($roll_goods_list, 'original_price', 'id');
        $goods_color_arr = array_column($roll_goods_list, 'goods_color', 'id');
        //用户类型映射，用于统计实际发放（仅普通用户，不含主播、机器人）
        $user_type_arr = array_column($roll_user_list, 'type', 'user_id');
        $stats_value = 0;

        try {
            redis()->set('roll_opening:' . $data['roll_id'], 1, 600);
            $designated_winning = [];
            $user_bag = [];
            $message = [];

            //随机分配商品
            //将商品放入背包
            Db::startTrans();
            if (!empty($roll_user_list) && !empty($goods_price_arr)) {
                foreach ($roll_user_list as $k => $v) {
                    if ($v['selected_goods_id'] != 0) {
                        $rg_goods_key = array_search($v['id'], array_column($roll_goods_list, 'rg_id'));
                        $designated_winning[] = [
                            'user_id'          => $v['user_id'],
                            'roll_id'          => $data['roll_id'],
                            'goods_id'         => $v['goods_id'],
                            'roll_goods_id'    => $v['id'],
                            'roll_goods_price' => $v['show_price'],
                        ];
                        if ($v['type'] == 1) {
                            $stats_value += floatval($v['show_price']);
                        }
                        if ($roll_goods_list[$rg_goods_key]['is_jkb'] == 0) {
                            $user_bag[] = [
                                'user_id'              => $v['user_id'],
                                'type'                 => 2,
                                'goods_id'             => $v['goods_id'],
                                'goods_price'          => $goods_price_arr[$v['goods_id']],
                                'goods_color'          => $goods_color_arr[$v['goods_id']],
                                'relation_id'          => $data['roll_id'],
                                'goods_original_price' => $goods_origin_price_arr[$v['goods_id']],
                                'from'                 => UserBagConst::FROM_ROLL,
                            ];
                            UserBusiness::where('id', $v['user_id'])
                                ->inc('bag_amount', floatval($goods_price_arr[$v['goods_id']]))
                                ->update();
                        } else {
                            UserBusiness::incr(
                                $v['user_id'],
                                'amount',
                                $goods_price_arr[$v['goods_id']],
                                UserBusinessConst::FROM_ROLL_ROOM,
                                false,
                                'roll房奖励',
                            );
                        }

                        $goods_item = Db::name('goods')->where(['id' => $v['goods_id']])
                            ->field('name,image')
                            ->find();
                        $text = $roll_goods_list[$rg_goods_key]['is_jkb'] == 0 ? $goods_item['name'] : $goods_price_arr[$v['goods_id']] . $goods_item['name'];
                        [$noticeText, $noticeJson] = notice_lang('The Roll room you are in: %s has drawn the winner!', [$roll_info['roll_name']]);
                        $message[] = [
                            'user_id'    => $v['user_id'],
                            'text'       => $noticeText,
                            'text_json'  => json_encode($noticeJson, JSON_UNESCAPED_UNICODE),
                            'image'      => $goods_item['image'],
                            'action'     => 'details',
                            'action_url' => $data['roll_id'],
                        ];

                        unset($roll_goods_list[$rg_goods_key]);
                        unset($roll_user_list[$k]);
                        sort($roll_goods_list);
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
                    if ($user_type_arr[$roll_user_arr[$user_id_key]] == 1) {
                        $stats_value += floatval($goods_price_arr[$rand_goods_arr[$rand_key]]);
                    }
                    if ($roll_goods_list[$rg_goods_key]['is_jkb'] == 0) {
                        $user_bag[] = [
                            'user_id'              => $roll_user_arr[$user_id_key],
                            'type'                 => 2,
                            'goods_id'             => $rand_goods_arr[$rand_key],
                            'goods_price'          => $goods_price_arr[$rand_goods_arr[$rand_key]],
                            'goods_color'          => $goods_color_arr[$rand_goods_arr[$rand_key]],
                            'relation_id'          => $data['roll_id'],
                            'goods_original_price' => $goods_origin_price_arr[$rand_goods_arr[$rand_key]],
                            'from'                 => UserBagConst::FROM_ROLL,

                        ];
                        UserBusiness::where('id', $roll_user_arr[$user_id_key])
                            ->inc('bag_amount', floatval($goods_price_arr[$rand_goods_arr[$rand_key]]))
                            ->update();
                    } else {
                        UserBusiness::incr(
                            $roll_user_arr[$user_id_key],
                            'amount',
                            $goods_price_arr[$rand_goods_arr[$rand_key]],
                            UserBusinessConst::FROM_ROLL_ROOM,
                            false,
                            'roll房奖励',
                        );
                    }

                    $goods_item = Db::name('goods')
                        ->where(['id' => $rand_goods_arr[$rand_key]])
                        ->field('name,image')
                        ->find();
                    $text = $roll_goods_list[$rg_goods_key]['is_jkb'] == 0 ? $goods_item['name'] : $goods_price_arr[$rand_goods_arr[$rand_key]] . $goods_item['name'];
                    [$noticeText, $noticeJson] = notice_lang('The Roll room you are in: %s has drawn the winner!', [$roll_info['roll_name']]);
                    $message[] = [
                        'user_id'    => $v['user_id'],
                        'text'       => $noticeText,
                        'text_json'  => json_encode($noticeJson, JSON_UNESCAPED_UNICODE),
                        'image'      => $goods_item['image'],
                        'action'     => 'details',
                        'action_url' => $data['roll_id'],
                    ];

                    unset($roll_user_arr[$user_id_key]);
                    unset($rand_goods_arr[$rand_key]);
                    unset($roll_goods_list[$rg_goods_key]);
                    sort($rand_goods_arr);
                    sort($roll_user_arr);
                    $roll_goods_list = self::twodshuffle($roll_goods_list);
                }
            }

            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-插入数据', [$designated_winning, $message, $user_bag], 'mysql');

            $roll_status_item = Db::name('roll')->where('id', $data['roll_id'])->value('status');
            if ($roll_status_item != 3) {
                if (count($designated_winning) > 200) {
                    Db::name('roll_log')->limit(200)->insertAll($designated_winning);
                    Db::name('sys_message_log')->limit(200)->insertAll($message);
                    Db::name('user_bag')->limit(200)->insertAll($user_bag);
                } else {
                    Db::name('roll_log')->insertAll($designated_winning);
                    Db::name('sys_message_log')->insertAll($message);
                    Db::name('user_bag')->insertAll($user_bag);
                }

                Db::name('roll')->where('id', $data['roll_id'])->update([
                    'status'      => 3,
                    'stats_value' => $stats_value,
                ]);
            }

            Db::commit();
            $rollService = new RollService();
//            $rollService->socketRoomEndNotice($data['roll_id']);
            debugLog('AutoOpenRoom', $data['roll_id'], 'roll房自动开奖-改变状态', $data, 'mysql');
        } catch (\Throwable $e) {
            Db::rollback();
            error_log_out($e);
            redis()->del('roll_opening:' . $data['roll_id']);
            debugLog('AutoOpenRoom开奖错误', $data['roll_id'], '', [$e->getLine(), $e->getMessage()], 'mysql');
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
            $newarray = [$count];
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
}
