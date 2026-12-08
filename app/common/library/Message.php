<?php

namespace app\common\library;

class Message
{

    // 信息码 code
    const CODE_SUCCESS = 200; // @var int 请求成功
    const CODE_BAD = 403; // @var int 请求报文语法错误

    // 消息编号 cmd
    const CMD_HEART = 1000; //** @var int 心跳 */
    const CMD_MESSAGE = 2000; // @var int 普通消息
    const CMD_LOGIN = 2001; // @var int 登录
    const CMD_OTHER_LOGIN = 2002;
    const CMD_USER_INFO = 2010; // 用户信息更新推送
    const CMD_GIFT_PUSH = 2015; // 资源推送
    const CMD_PAY_SUCCESS = 2020; // 充值成功

    const CMD_ADVICE = 4999; // 全服通知, 接口返回code=999则前端开启全服维护状态
    const CMD_KICK_USER = 4000; // 踢用户掉线推送

    const CMD_GET_BOX_LOG_LIST = 3101; //获取首页开箱记录
    const CMD_GET_BOX_LOG_BY_ID = 3102; //获取某个开箱的记录
    const CMD_PUSH_DROP_NOTICE = 3103; //推送开箱/对战掉落跑马灯(20条滑动窗口)
    const CMD_PUSH_MAX_DROP = 3104; //刷新全场最高价掉落并全量推送
    const CMD_GET_DROP_NOTICE = 3105; //客户端请求当前掉落数据(20条最近掉落+最高价掉落)
    const CMD_PUSH_ROOM_INFO_UPDATE = 3201; //推送房间内信息更新
    const CMD_JOIN_ROOM = 3203; //加入ROLL房间
    const CMD_LEAVE_ROOM = 3204; //离开ROLL房间
    const CMD_JOIN_ROOM_LIST = 3205; //进入ROLL房列表
    const CMD_LEAVE_ROOM_LIST = 3206; //离开ROLL房列表
    const CMD_PUSH_ROOM_LIST_UPDATE = 3202; //推送房间列表更新
    const CMD_LEAVE_ROOM_LIST_INSERT= 3207; //有新开房间,前端需要刷新第一页
    const CMD_ROOM_END_LOTTTLE_DETAIL= 3209; //roll 开奖结束详情

    const CMD_ROOM_END_LOTTTLE_LIST = 5201; //roll 开奖结束列表

    const CMD_LEAVE_BATTLE_LIST_UPDATE = 4201; //推送对战列表更新
    const CMD_JOIN_BATTLE = 4202; //加入对战房间
    const CMD_LEAVE_BATTLE = 4204; //离开对战房间
    const CMD_PUSH_BATTLE_INFO_UPDATE = 4203; //推送对战房间更新
    const CMD_JOIN_BATTLE_LIST = 4205; //进入对战列表
    const CMD_LEAVE_BATTLE_LIST = 4206; //离开对战列表
    const CMD_LEAVE_BATTLE_LOTTLYE = 4208; //对战开奖
    const CMD_LEAVE_BATTLE_END = 4209; //对战结束
    const CMD_RECHARGE_SUCCESS = 3301; // 充值成功通知  order_no=订单号,order_amount=订单金额,amount=用户余额,status=状态[1=成功,0=失败]
    const CMD_GOODS_ORDER_IN_HOLD = 3302; // 饰品支付二次确认成功 order_no=订单号,order_amount=订单金额
    const CMD_GET_NOTICES = 5101; //获取系统消息

    const GROUP_BOX_LIST = 'group:boxList';
    const GROUP_ROLL_ROOM_USER = 'group:RoomUser:';  // 在房间内页面的用户
    const GROUP_ROLL_ROOM_LIST = 'group:RoomList'; //  在房间列表页面的用户

    const GROUP_BATTLE_ROOM_USER = 'group:BattleUser:';  // 在对战页面的用户
    const GROUP_BATTLE_ROOM_LIST = 'group:BattleList'; //  在对战列表页面的用户
    public static function json($cmd, $data = null, $msg = '', $code = Message::CODE_SUCCESS)
    {
        return json_encode([
            'cmd'  => $cmd,
            'msg'  => $msg,
            'code' => $code,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE);
    }
}
