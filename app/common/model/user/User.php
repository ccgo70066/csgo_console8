<?php

namespace app\common\model\user;

use app\common\library\ParseData;
use think\facade\Cache;
use think\facade\Db;
use think\Model;

class User extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    protected static $allowFields = [
        '*'
    ];

    /**
     * 设置IP转换
     * @access  public
     * @param   $ip
     * @return  mixed
     */
    public function setIPAttr($ip)
    {
        return ParseData::setIPAttr($ip);
    }

    /**
     * 获取IP转换
     * @access  public
     * @param   $ip
     * @return  mixed
     */
    public function getIPAttr($ip)
    {
        return ParseData::getIPAttr($ip);
    }

    /**
     * 验证邮箱
     * @param $email
     */
    public static function getByEmail($email)
    {
        return self::where('email', $email)->find();
    }

    public static function refresh_relation($user_id, $to_user_id = null)
    {
        cache_clear("small_data_user_{$user_id}");
        cache("user_relation:{$user_id}", null);
        cache("user:$user_id", null);
        if ($to_user_id) {
            cache("user_relation:{$to_user_id}", null);
            cache_clear("small_data_user_{$to_user_id}");
        }
    }

    /**
     * 随机获取跳跃式用户id
     */
    public static function getUserSkipId()
    {
        $key = 'user_skip_id:ids';
        $max_key = 'user_skip_id:max_id';
        $redis = redis();
        $ids_len = $redis->sCard($key);
        $max_len = 100;
        if ($ids_len <= $max_len) {
            $last_user_id = $redis->get($max_key) ?: Db::name('user')->max('id');
            !$last_user_id && $last_user_id = 100001;
            $ids = [];
            for ($i = 0; $i < ($max_len - $ids_len) + 50; $i++) {
                $last_user_id += random_int(2, 5);
                $ids[] = $last_user_id;
            }
            $redis->set($max_key, $last_user_id);
            $redis->sAdd($key, ...$ids);
        }

        return $redis->sPop($key);
    }

    public static function statusMap()
    {
        $maps = [
            0 => '封禁',
            -1 => '注销',
            1 => '正常',
        ];
        return $maps;
    }

    /**
     * 获取用户类别
     * 价格等级：1=用户,2=游戏主播,3=机器人,4=对战机器人
     */
    public static function getTypeMaps()
    {
        $maps = [
            1 => '用户',
            2 => '主播',
            3 => '机器人',
            4 => '对战机器人',
        ];
        return $maps;
    }

    /**
     * 开箱拉升档位
     * 开箱拉升档位（0=0%、1=1%、2=2%、3=3%、4=4%、5=5%）
     */
    public static function getBoxPlayLevel()
    {
        //$maps = [
        //    1 => "第一档(上浮1%出金率)",
        //    2 => "第二档(上浮2%出金率)",
        //    3 => "第三档(上浮3%出金率)",
        //    4 => "第四档(上浮4%出金率)",
        //    5 => "第五档(上浮5%出金率)",
        //];
        $maps = [
            1 => "第一档(上浮1%概率)",
            2 => "第二档(上浮2%概率)",
            3 => "第三档(上浮3%概率)",
            4 => "第四档(上浮4%概率)",
            5 => "第五档(上浮5%概率)",
        ];
        return $maps;
    }

    /**
     * 出金功能
     * 说明：出金分为1-10，对应功能为，开启1-10次后的盲盒，下次在开，就会100%出一个最高级品质的饰品
     */
    public static function getAmountLevel()
    {
        $maps = [
            1 => "每1次必出金",
            2 => "每2次必出金",
            3 => "每3次必出金",
            4 => "每4次必出金",
            5 => "每5次必出金",
            6 => "每6次必出金",
            7 => "每7次必出金",
            8 => "每8次必出金",
            9 => "每9次必出金",
            10 => "每10次必出金",
        ];
        return $maps;
    }

    public function business()
    {
        return $this->belongsTo(UserBusiness::Class, 'id', 'id');
    }
}
