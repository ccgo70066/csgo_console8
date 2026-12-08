<?php


namespace app\admin\controller\log;

use app\AdminController;
use app\common\ConstDefined\CommonConst;
use app\common\ConstDefined\UserBagConst;
use app\common\model\log\UserBag as UserBagModel;
use app\common\model\user\User;
use think\facade\Db;

use function fast\e;

/**
 * user_recharge
 * 充值记录
 * Class Userrecharge
 * @package app\admin\controller\log
 */
class UserBag extends AdminController
{
    /**
     */
    public function __construct ()
    {
        parent ::__construct();
        $this -> model = new UserBagModel();
    }

    /**
     * 默认生成的方法为index/add/edit/del/status 五个方法
     * 当创建CURD的时候，DIY的函数体和模板为空，请自行编写代码
     */


    public function index ()
    {
        if (request() -> isAjax()) {
            $page    = (int)input('page' , 1);
            $limit   = (int)input('limit' , 10);
            $field   = input('field' , '');
            $order   = input('order' , '');
            $is_sell = input('is_sell' , 0);

//            $where = $this->buildSelectParams();
            $where = [];
            $all   = \request() -> all();
            if (!empty($all[ 'user_id' ])) {
                $where[] = ['user_id' , '=' , (int)$all[ 'user_id' ]];
            }
            if (!empty($all[ 'take_delivery' ])) {
                if (in_array($all[ 'take_delivery' ] , [0 , 3])) {
                    $where[] = ['is_sell' , '=' , 0];
                }
                $where[] = ['take_delivery' , '=' , $all[ 'take_delivery' ]];
            }
            if ($is_sell <> 999) {
                if ($is_sell === 0) {
                    $where[] = ['take_delivery' , 'in' , [0 , 1 , 3]];
                }
                $where[] = ['is_sell' , '=' , $is_sell];
            }
            if (!empty($all[ 'type' ])) {
                $where[] = ['type' , '=' , $all[ 'type' ]];
            }

            $with  = [
                'goods' => function ($query) {
                    $query -> field('id,name,image,show_price');
                } ,
                'user'  => function ($query) {
                    $query -> field('id,nickname,uid');
                }
            ];
            $count = $this -> model
                -> with($with)
                -> where($where) -> count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page  = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort  = 'id';
                $order = 'desc';
            }

            $list = $this -> model -> with($with)
                                   -> where($where)
                                   -> limit($limit)
                                   -> page($page)
                                   -> order($sort , $order)
                                   -> select()
                                   -> toArray();

            foreach ($list as &$item) {
                $item[ 'goods_name' ] = $item[ 'goods' ][ 'name' ] ?? '--';
                $item['goods_price'] = CommonConst::displayPrice($item['goods']['show_price'],2);
                $item[ 'goods_image' ] = isset($item[ 'goods' ][ 'image' ]) ? cdnurl($item[ 'goods' ][ 'image' ]) : '--';
                $item[ 'uid' ]         = $item[ 'user' ][ 'uid' ] ?? '--';
                $item[ 'user_name' ]   = $item[ 'user' ][ 'nickname' ] ?? '--';
                unset($item[ 'user' ] , $item[ 'goods' ]);
            }
            return $this -> success('查询成功' , null , $list , $count);
        }

        return $this -> view(
            '/log/userBag/index' ,
            [
                'user_id' => input('user_id' , ''),
                'resourceTypeList' => UserBagConst::getResourceType()
            ]
        );
    }

    public function historyBag ()
    {

        if (request() -> isAjax()) {

            $uid = input('uid','');
            $name = input('name','');
            $page    = (int)input('page' , 1);
            $limit   = (int)input('limit' , 10);
            $type = input('type','');
            $create_time = input('create_time','');
            $change_operation = input('change_operation','');
            $update_time = input('update_time','');
            $where = [];
            if (!empty($uid)){
                $where[] = ['u.uid','=',$uid];
            }
            if (!empty($name)){
                $where[] = ['g.name','like','%'.$name.'%'];
            }if (!empty($type)){
                $where[] = ['ub.type','=',$type];
            }if (!empty($create_time)){
                $where[] = ['ub.create_time','between',explode(' - ' , $create_time)];
            }if (!empty($update_time)){
                $where[] = ['ub.update_time','between',explode(' - ' , $update_time)];
            }

            $whereRaw = 'ub.is_sell <> 0 or ub.take_delivery = 2';
            if ($change_operation == 1){
               $whereRaw = 'ub.is_sell <> 0';
            }elseif ($change_operation == 2){
                $whereRaw = 'ub.take_delivery = 2';
            }

            $list = Db ::name('user_bag')
                       -> alias('ub')
                       -> join('user u' , 'u.id = ub.user_id')
                       -> join('goods g' , 'g.id = ub.goods_id')
                       -> where('u.type' , 1)
                       -> where($where)
                        ->page($page,$limit)
//                        ->whereRaw('TIMESTAMPDIFF(DAY, ub.create_time, ub.update_time) > 1')
                ->whereRaw('date(ub.create_time) != date(ub.update_time)')
                       -> whereRaw($whereRaw)
                        ->order('ub.update_time desc')
                       -> field('g.name,u.nickname,u.uid,ub.type,ub.create_time,ub.update_time,ub.is_sell,ub.take_delivery') -> select() -> toArray();
            $count = Db ::name('user_bag')
                        -> alias('ub')
                        -> join('user u' , 'u.id = ub.user_id')
//                ->whereRaw('TIMESTAMPDIFF(DAY, ub.create_time, ub.update_time) > 1')
                ->whereRaw('date(ub.create_time) != date(ub.update_time)')
                        -> join('goods g' , 'g.id = ub.goods_id')
                        -> where('u.type' , 1)
                        -> where($where)
                        -> whereRaw($whereRaw)
                        ->count();
            foreach ($list as &$v) {

                if ($v[ 'is_sell' ] == 1) {
                    $v[ 'change_operation' ] = '分解';
                } else if ($v[ 'take_delivery' ] == 2) {
                    $v[ 'change_operation' ] = '取回成功';
                }


            }
            return $this -> success('查询成功' , null , $list , $count);
        }
                return $this -> view(
                    '/statistics/system_daily_newspaper/hisotry',
                    [
                        'resourceTypeList' => UserBagConst::getResourceType()
                    ]
                );
    }
}
