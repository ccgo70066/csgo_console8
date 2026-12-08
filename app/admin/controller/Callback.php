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
use app\common\ConstDefined\CommonConst;
use app\common\ConstDefined\GoodsConst;
use app\common\library\Message;
use app\common\model\box\Box as BoxModel;
use app\common\model\box\BoxGoods as BoxGoodsModel;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsRecoveryOrder;
use app\common\model\user\User as UserModel;
use app\common\model\user\UserBusiness;
use app\common\service\InviteService;
use app\common\service\V5Service;
use app\Constant\BattleConstant;
use app\Constant\GoodsConstant;
use DateTime;
use DateTimeZone;
use fast\Http;
use GatewayClient\Context;
use GatewayClient\Gateway;
use support\Log;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Cache;
use think\facade\Db;

class Callback extends AdminController
{
    public $noNeedAuth = ['*'];

    public function __construct()
    {
        parent::__construct();
    }

    public function v5()
    {
        $result = input();
        debugLog('v5', 'callback', 'input', $result);

        $v5Service = new V5Service();
        if (getenv('app_server') == 'prod' && !$v5Service->verifySign($result)) {
            debugLog('v5', 'callback', '验签失败', $result);
            return json(['code' => 403, 'msg' => 'sign verify failed']);
        }

        if (isset($result['event']) && $result['event'] == 'recycle') { //库存回收回调
            $order_no = $result['merchantOrderNo'];
            if ($result['status'] == 'success' && $result['creditAmount'] > 0) {
                Db::name('payx_order')->where('order_no', $order_no)->where('status', '>', 1)
                    ->update(['amount' => $result['creditAmount'],]);
                UserBusiness::orderSuccess($order_no, $result['orderNo']);
            } elseif ($result['status'] == 'in_hold') { // 二次确认
                $order = Db::name('payx_order')->where('order_no', $order_no)->where('status', '>', 1)->find();
                Db::name('payx_order')->where('order_no', $order_no)->update(['status' => 4]);
                $price = $order['amount'] + UserBusiness::getPromoCodeAmountPreview($order['amount'], $order['promocode'], $order['user_id']);
                Gateway::sendToUid(
                    $order['user_id'],
                    Message::json(
                        Message::CMD_GOODS_ORDER_IN_HOLD,
                        ['order_no' => $order_no, 'order_amount' => CommonConst::priceArr($price),]
                    )
                );
                $result = $v5Service->queryRecycleOrder($order_no);
                cache('goodsOrder:' . $order_no, $result['inHoldUntil'], $result['inHoldUntil'] - time());
            } elseif ($result['status'] == 'fail') {
                Db::name('payx_order')->where('order_no', $order_no)->where('status', '>', 1)
                    ->update(['status' => 0,]);
            }
        } else {  // 饰品取回回调
            GoodsService::syncRecoveryOrder($result);
        }
    }
}
