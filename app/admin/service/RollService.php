<?php

namespace app\admin\service;

use app\common\model\roll\RollUser;
use app\common\model\roll\Roll as RollModel;
use app\common\model\roll\RollGoods as RollGoodsModel;
use app\common\library\Message;
use app\Constant\RollConstant;
use GatewayClient\Gateway;
use think\facade\Db;

class RollService
{
    private $error = '';

    public function __construct()
    {
        gateway_init();
    }
    public function setError($msg)
    {
        $this->error = $msg;
    }

    public function getError()
    {
        return $this->error;
    }

    public function getRollDetail($roll_id, $user_id = '')
    {
        $roll_info = $this->getRollInfo($roll_id);
        $roll_info['end_time'] = $roll_info['lottery_time'];
        $roll_info['lottery_time'] = strtotime($roll_info['lottery_time']) - time();
        $roll_info['status'] = 2;
        if (!empty($user_id)) {
            $is_exits = (new RollUserService())->getItem($user_id, $roll_id);

            if (!empty($is_exits)) {
                $roll_info['status'] = 1;
            }
        }

        return $roll_info;
    }

    public function getRollUser($roll_id, $page = 1, $limit = 20)
    {
        return RollUser::alias('ru')
            ->join('user', 'user.id = ru.user_id')
            ->where('roll_id', $roll_id)
            ->field('user.nickname,user.avatar')
            ->page($page)
            ->limit($limit)
            ->select();
    }

    public function getRollUserCount($roll_id)
    {
        return RollUser::alias('ru')
            ->join('user', 'user.id = ru.user_id')
            ->where('roll_id', $roll_id)
            ->count();
    }

    public function getRollGoods($roll_id, $page = 1, $limit = 20)
    {
        return RollGoodsModel::where('rg.roll_id', $roll_id)->alias('rg')
            ->leftJoin('goods goods', 'goods.id = rg.goods_id')
            ->field('rg.goods_color,goods.name,goods.image as goods_image,goods.show_price')
            ->page($page)
            ->limit($limit)
            ->order('goods.show_price desc')
            ->select()
            ->toArray();
    }

    /**
     * 参与人数，以及头像
     * 参与的商品，以及总价值
     * @param $roll_id
     * @return array
     */
    public function getRollInfo($roll_id)
    {
        return RollModel::where(['id' => $roll_id])
            ->alias('r')
            ->field('r.roll_name,r.roll_code,r.roll_type,r.image as roll_image,r.limit_user_num,r.goods_num,
            r.lottery_time,r.total_value,r.remark,r.rule_txt,r.status as end_status,r.is_show')
            ->find();
    }

    public function socketNotice($roll_id, $user_id = '', $show = 1)
    {
        $room = Db::name('roll')->alias('r')
            ->where('r.id', $roll_id)
            ->field('id,roll_type,roll_name,image,users_num,lottery_time,status as end_status,is_show')
            ->order('sort asc,status asc,id desc')
            ->find();
        $room['lottery_time'] = strtotime($room['lottery_time']) - time() < 0 ? 0 : strtotime($room['lottery_time']) - time();

        $room['is_show'] = $show;
        $goods = Db::name('roll_goods')->alias('rg')
            ->join('goods g', 'rg.goods_id=g.id')
            ->where('roll_id', $room['id'])
            ->field('sum(g.show_price) as goods_price_sum,count(rg.id) as goods_num')
            ->find();
        $goodsData['total_amount'] = $goods['goods_price_sum'] ?? 0;
        $goodsData['count'] = $goods['goods_num'] ?? 0;

        $info  = $this->getRollDetail($roll_id, $user_id);
        $list  = $this->getRollUser($roll_id);
        $count = $this->getRollUserCount($roll_id);
        $goodsData['list'] = $this->getRollGoods($roll_id);
        $res   = ['info' => $info , 'userList' => $list , 'userCount' => $count, 'goodsList' => $goodsData];
        Gateway::sendToGroup(
            Message::GROUP_ROLL_ROOM_USER . $roll_id,
            Message::json(Message::CMD_PUSH_ROOM_INFO_UPDATE, $res)
        );
    }

    public function socketNoticeRoll($roll_id, $show = 1, $no_join = 2)
    {
        return;
        $room = Db::name('roll')->alias('r')
            ->where('r.id', $roll_id)
            ->field('id,roll_type,roll_name,image,users_num,lottery_time,status as end_status')
            ->order('sort asc,status asc,id desc')
            ->find();

        $room['is_show'] = $show;
        $room['goods_image'] = Db::name('roll_goods')->alias('rg')
            ->join('goods g', 'rg.goods_id=g.id')
            ->where('roll_id', $roll_id)
            ->limit(3)
            ->order('rg.is_recommend desc,g.show_price desc')
            ->column('image');

        $goods = Db::name('roll_goods')->alias('rg')
            ->join('goods g', 'rg.goods_id=g.id')
            ->where('roll_id', $room['id'])
            ->field('sum(g.show_price) as goods_price_sum,count(rg.id) as goods_num')
            ->find();
        $room['goods_price_sum'] = $goods['goods_price_sum'] ?? 0;
        $room['goods_num'] = $goods['goods_num'] ?? 0;
        $room['lottery_time'] = strtotime($room['lottery_time']) - time() < 0 ? 0 : strtotime($room['lottery_time']) - time();
        $room['is_join']  = 2;
        $room['no_join'] = $no_join;
        Gateway::sendToGroup(
            Message::GROUP_ROLL_ROOM_LIST,
            Message::json(Message::CMD_PUSH_ROOM_LIST_UPDATE, $room)
        );
    }

    /*
     * 同步饰品价格
     */
    public static function syncGoodsPrice($rollId)
    {
        $model = new RollGoodsModel();
        try {
            Db::startTrans();
            //总价值
            $totalPrice = $model->alias('rg')
                ->leftJoin('goods', 'goods.id = rg.goods_id')
                ->where('roll_id', $rollId)
                ->sum('show_price');

            RollModel::where('id', $rollId)
                ->update([
                    'total_value' => $totalPrice,
                ]);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
        }
    }


    public function getRollGoodsItem($roll_id, $page = 1, $limit = 20)
    {
        return Db::name('roll_goods')->where('rg.roll_id', $roll_id)
            ->alias('rg')
            ->leftJoin('goods goods', 'goods.id = rg.goods_id')
            ->leftJoin('roll_log rl', 'rl.roll_id = rg.roll_id and rl.goods_id=rg.goods_id AND rl.roll_goods_id = rg.id')
            ->leftJoin('user u', 'u.id = rl.user_id')
            ->field('rg.goods_color,goods.name,goods.image as goods_image,goods.show_price,rl.roll_goods_price,
            u.avatar,u.nickname')
            ->page($page)
            ->limit($limit)
            ->order('goods.show_price desc')
            ->select()
            ->toArray();
    }

    public function socketRoomEndNotice($roll_id, $user_id = '', $show = 1)
    {
        return;
        $room = Db::name('roll')->alias('r')
            ->where('r.id', $roll_id)
            ->field('id,roll_type,roll_name,image,users_num,lottery_time,status as end_status')
            ->order('sort asc,status asc,id desc')
            ->find();

        $room['is_show'] = $show;
        $room['goods_image'] = Db::name('roll_goods')->alias('rg')
            ->join('goods g', 'rg.goods_id=g.id')
            ->where('roll_id', $roll_id)
            ->limit(3)
            ->order('rg.is_recommend desc,g.show_price desc')
            ->column('image');

        $goods = Db::name('roll_goods')->alias('rg')
            ->join('goods g', 'rg.goods_id=g.id')
            ->where('roll_id', $room['id'])
            ->field('sum(g.show_price) as goods_price_sum,count(rg.id) as goods_num')
            ->find();
        $room['goods_price_sum'] = $goods['goods_price_sum'] ?? 0;
        $room['goods_num'] = $goods['goods_num'] ?? 0;
        $room['lottery_time'] = strtotime($room['lottery_time']) - time() < 0 ? 0 : strtotime($room['lottery_time']) - time();
        $room['is_join']  = 2;
        $room['no_join'] = 1;
        debugLog('开奖socket更新roll房列表',Message::GROUP_ROLL_ROOM_USER,Message::CMD_ROOM_END_LOTTERY_DETAIL,$room,'mysql');
        
        Gateway::sendToGroup(
            Message::GROUP_ROLL_ROOM_LIST,
            Message::json(Message::CMD_ROOM_END_LOTTERY_LIST, $room)
        );

        //获取所有的饰品
        $rollGoods = $this->getRollGoodsItem($roll_id, 1, 500);
        foreach ($rollGoods as &$rollGood) {
            if ((double)$rollGood['roll_goods_price'] > 0) {
                $rollGood['show_price'] = $rollGood['roll_goods_price'];
            }
            unset($rollGood['roll_goods_price']);
        }
        $goodsInfo['total_amount'] = round(array_sum(array_column($rollGoods, 'show_price')), 2) ?? 0;
        $goodsInfo['count'] = count($rollGoods);
        unset($rollGoods);

        //更新roll房：总价值、饰品数量


        //获取第一页的饰品
        $goodsLists = $this->getRollGoodsItem($roll_id);
        foreach ($goodsLists as &$goodsList) {
            if ((double)$goodsList['roll_goods_price'] > 0) {
                $goodsList['show_price'] = $goodsList['roll_goods_price'];
            }
            unset($goodsList['roll_goods_price']);
        }

        $info  = $this->getRollDetail($roll_id, $user_id);
        $userList  = $this->getRollUser($roll_id);
        $userCount = $this->getRollUserCount($roll_id);
        $goodsInfo['list'] = $goodsLists;

        $res = ['info' => $info , 'userList' => $userList , 'userCount' => $userCount, 'goodsList' => $goodsInfo];
        debugLog('开奖socket',Message::GROUP_ROLL_ROOM_USER,Message::CMD_ROOM_END_LOTTERY_DETAIL,$res,'mysql');
        Gateway::sendToGroup(
            Message::GROUP_ROLL_ROOM_USER . $roll_id,
            Message::json(Message::CMD_ROOM_END_LOTTERY_DETAIL, $res)
        );
    }

    /**
     * 同步roll信息（总价值、饰品数量）
     * @param $data
     * @return false|void
     */
    public static function syncRollDate($data)
    {
        $rollService = new RollService();
        $roll = $rollService->getRollInfo($data['id']);
        if (!$roll) {
            return false;
        }
        if ($roll['end_status'] <> RollConstant::STATUS_ONGOING) {
            return false;
        }

        try {
            $rollGoods = $rollService->getRollGoods($data['id'], 1, 500);
            $total_value = array_sum(array_column($rollGoods, 'show_price'));
            $goods_num = count($rollGoods);
            $rollUpdate = [
                'total_value' => round($total_value, 2),
                'goods_num' => $goods_num,
                'is_price_change' => 0
            ];
//            debugLog('SyncRollDateBuilderDelayed', $data['id'], '更新roll房信息（总价值、饰品数量）1', $rollUpdate, 'mysql');
            RollModel::where('id', $data['id'])->update($rollUpdate);
            unset($rollGoods);
        } catch (\Exception $e) {
            error_log_out($e);
        }
    }
}
