<?php

declare(strict_types=1);
namespace app\common\service;
use app\common\model\user\User;
use support\Log;
use think\Exception;
use think\facade\Db;

class UserStatistics{

    const SWITCH=2;
    const SOURCETABLE = 'aa_user_details_statistics';
    const SOURCECONNECTION = 'chatya_statistics';
    /**
     * @function getuserinfo 获取用户信息
     * @param $user_id
     * @return array 返回用户信息
     */
    private static function getuserinfo(int $user_id){
        if (empty($user_id)){
            return [];
        }
        return User::find($user_id)->toArray();
    }

    /**
     * @param array $order
     * @param array $userinfo
     * @return void
     * 需求：
     * 1、当日所有用户总充值（MQ队列埋点）
     * 2、当日新注册用户总充值（MQ队列埋点）
     * 3、当日所有用户充值JKB数（MQ队列埋点）
     * 4、当日新注册用户充值JKB数（MQ队列埋点）
     * 5、当日所有用户购买VIP会员数（MQ队列埋点）
     * 6、当日所有用户购买VIP会员数（MQ队列埋点）
     * 7、当日新注册用户购买VIP会员数（MQ队列埋点）
     * 8、当日注册并且购买了VIP的用户数（购买会员接口埋点）
     */
    public static function entrance(array $order){
        /**user _pay_log => $order
         * type 1充值JKB  2购买vip
         * ad_flag  用户广告标识
         * pay_amount 金额
         * amount JKB
         * system  平台:1=ios,2=android,3=h5,4=web
         *
         */

        /**
         * user   => $userinfo
         * create_time 创建时间
         * packet 注册包名
         *
         */
        try {
            $userinfo = self::getuserinfo($order['user_id']);
            if (empty($userinfo)){
                return [];
            }

            $product_name = Db::name('channel') -> where('name',$userinfo['packet'])->value('product_name');

            $insert = [
                'user_id'   => $order['user_id'],
                'pack_name' => isset($userinfo['packet']) ? $userinfo['packet'] : '',
                'ad_flag'   => isset($order['ad_flag']) ? $order['ad_flag'] : 0,
                'system'    => isset($userinfo['system']) ? $userinfo['system'] : '',
                'area_id' => $userinfo['area_id'],
                'type'      => $order['type'],
                'is_new'    => 2,
                'create_time' => date('Y-m-d H:i:s',time()),
                'update_time' => date('Y-m-d H:i:s',time()),
                'register_time' => $userinfo['create_time'],
                'product_name' => $product_name,
            ];

            //获取当前整天
            $day = substr($userinfo['create_time'], 0,10);
            //判断是否为新用户
            if($day == date('Y-m-d')){
                $insert['is_new'] = 1;
            }

            //判断当前是否为充值JKB还是VIP
            if($order['type'] == 1){
                //JKB
                $insert['amount'] = $order['card_price'];
                $insert['diamonds_munber'] = $order['amount'];
            }else if ($order['type'] == 2){
                $insert['type'] = 2;
                $insert['amount'] = $order['card_price'];
            }
            $tableSuffx = self::SOURCETABLE;
            //开启水平分表
            if (self::SWITCH == 1){
                $today = date('Y-m-d',time());
                $tableSuffx = self::horizontalTable($today);
            }



            $res = Db::connect(self::SOURCECONNECTION)->table($tableSuffx) -> insert($insert);



            if (!$res){
                $insert['tableSuffx'] = $tableSuffx;
                debugLog('userstatistics/entrance', $order['user_id'], '用户统计埋点', json_encode($insert));
            }
        }catch (Exception $e){
            debugLog('userstatistics/entrance', $order['user_id'], '用户统计埋点', json_encode($insert));
            echo $e->getMessage();
        }

    }
    /**
     * @function horizontalTable 水平分表操作
     * @param string $today
     *
     * @return string
     */
    private static function horizontalTable(string $today):string {
        $tableSuffx = self::calculateTableSuffix($today);

        if (self::isExitsTable($tableSuffx)){
            return self::SOURCETABLE;
        }else{
            self::createTable($tableSuffx);
            return $tableSuffx;
        }

    }
    /**
     * @function isExitsTable 验证表是否存在
     * @param $tablename 表名
     * @return bool
     */
    private static function isExitsTable(string $tablename):bool {
        if (Db::connect(self::SOURCECONNECTION)->hasTable($tablename)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * @function createTable 创建表
     * @param $TableSuffix 表名
     * @return null
     *
     */
    private static function createTable(string $TableSuffix){

        $tableStructure = Db::connect(self::SOURCECONNECTION)->query("SHOW CREATE TABLE ".self::SOURCETABLE);

        // 提取原始表的建表语句
        $createTableSQL = $tableStructure[0]['Create Table'];

        // 替换原始表名为目标表名
        $createTableSQL = str_replace(self::SOURCECONNECTION, $TableSuffix, $createTableSQL);

        // 创建目标表
        Db::connect(self::SOURCECONNECTION)->execute($createTableSQL);
        return ;
    }

    /**
     * @function calculateTableSuffix 根据日期规则生成表后缀
     * @param string date 日期
     * @return string
     *
     */
    public static function calculateTableSuffix(string $date):string
    {
        $year = date('Y', strtotime($date));
        $month = date('m', strtotime($date));

        // 根据2个月规则计算表后缀
        $tableSuffix = '';
        if ($month % 2 == 0) {
            $tableSuffix = $year . '_' . ($month - 1) . '_' . $month;
        } else {
            $tableSuffix = $year . '_' . $month . '_' . ($month + 1);
        }

        // 返回表后缀的值
        return self::SOURCETABLE . $tableSuffix;
    }
   public static function getTableSuffix(){
       $today = date('Y-m-d',time());
       if(self::SWITCH==1){
           return self::calculateTableSuffix($today);
       }else{
           return self::SOURCETABLE;
       }


   }

}
