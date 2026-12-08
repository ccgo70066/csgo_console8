<?php

use fast\Random;
use fast\Http;
use GatewayClient\Gateway;
use think\facade\Cache;
use think\facade\Db;
use util\minio\Minio;

function debugLog($module, $mark, $memo, $extend = [], $connect = '')
{
    try {
        if ($connect == 'mysql') {
            is_array($extend) && $extend = json_encode($extend, JSON_UNESCAPED_UNICODE);
            Db::name('debugLog')
                ->insert([
                    'module' => $module,
                    'mark'   => $mark,
                    'memo'   => $memo,
                    'extend' => $extend,
                ]);
        } else {
            Db::connect('mongo')->name('debugLog2')
                ->insert([
                    'module' => $module,
                    'mark'   => $mark,
                    'memo'   => $memo,
                    'extend' => $extend,
                ]);
        }
    } catch (\Throwable $e) {
        \support\Log::error('debugLog写入失败: ' . $e->getMessage());
    }
}


function debugLogMysql($module, $mark = '', $memo = '', $extend = [], $config = 'mysql')
{
    is_array($mark) && $mark = json_encode($mark, JSON_UNESCAPED_UNICODE);
    is_array($memo) && $memo = json_encode($memo, JSON_UNESCAPED_UNICODE);
    is_array($extend) && $extend = json_encode($extend, JSON_UNESCAPED_UNICODE);
    debugLog($module, $mark, $memo, $extend, $config);
}


function gateway_init()
{
    Gateway::$registerAddress = getenv('socket_reg_url') ?: '127.0.0.1:1236';
}

function redis()
{
    static $redis;
    if (!$redis) {
        $config = config('redis.default');
        $redis = new Redis();
        $redis->connect($config['host'], $config['port']);
        $redis->auth($config['password']);
        $redis->select($config['database'] ?? 1);
    }
    return $redis;
}

/**
 * redis分布式锁,如果锁存在则会设置失败，返回false
 * @param string $lockName 锁名
 * @param int    $second   锁时长，秒
 * @return bool
 */
function redisLock(string $lockName, int $second = 5)
{
    $redis = redis();
    return $redis->set($lockName, 1, ['nx', 'ex' => $second]);
}

/**
 * 清理锁
 * @param string $lockName 锁名
 * @param int    $second   锁时长，秒
 * @return bool
 */
function redisLockClear(string $lockName)
{
    $redis = redis();
    return $redis->del($lockName);
}

if (!function_exists('cache')) {
    /**
     * 缓存管理
     * @param mixed  $name    缓存名称，如果为数组表示进行缓存设置
     * @param mixed  $value   缓存值
     * @param mixed  $options 缓存参数
     * @param string $tag     缓存标签
     * @return mixed
     */
    function cache($name, $value = '', $options = null, $tag = null)
    {
        if (is_null($name)) {
            return false;
        }

        if ('' === $value) {
            // 获取缓存
            return 0 === strpos($name, '?') ? Cache::has(substr($name, 1)) : Cache::get($name);
        } elseif (is_null($value)) {
            // 删除缓存
            return Cache::delete($name);
        }

        // 缓存数据
        if (is_array($options)) {
            $expire = $options['expire'] ?? null; //修复查询缓存无法设置过期时间
        } else {
            $expire = $options;
        }

        if (is_null($tag)) {
            return Cache::set($name, $value, $expire);
        } else {
            return Cache::tag($tag)->set($name, $value, $expire);
        }
    }

    function cache_clear($tag)
    {
        $tagKey = Cache::getTagKey($tag);
        $keys = Cache::getTagItems($tagKey);
        Cache::deleteItems($keys);
        Cache::delete($tagKey);
        Cache::delete($tag);
    }

    function cache_handler()
    {
        /** @var Redis $handler */
        $handler = Cache::handler();
        return $handler;
    }
}

if (!function_exists('datetime')) {
    /**
     * 将时间戳转换为日期时间
     * @param int    $time   时间戳
     * @param string $format 日期时间格式
     * @return string
     */
    function datetime($time = null, $format = 'Y-m-d H:i:s')
    {
        $time == null && $time = time();
        $time = is_numeric($time) ? $time : strtotime($time);
        return date($format, $time);
    }
}


/**
 * 传入时间戳,计算距离现在的时间
 * @param number $timestamp 时间戳
 * @return string     返回多少以前
 */
function human_time($timestamp): string
{
    $timestamp = (int)substr($timestamp, 0, 10);
    $int = time() - $timestamp;
    if ($int < 60) {
        $str = __('just now');
    } elseif ($int < 3600) {
        $str = sprintf(__('%s minutes ago'), floor($int / 60));
    } elseif ($int < 86400) {
        $str = sprintf(__('%s hours ago'), floor($int / 3600));
    } elseif ($int < 2678400) {    //31天
        $str = sprintf(__('%s days ago'), floor($int / 86400));
    } elseif ($int < 31536000) {  //365天
        $str = sprintf(__('%s months ago'), floor($int / 2678400));
    } else {
        $str = date('Y-m-d H:i:s', $timestamp);
    }
    return $str;
}


/**
 * 自增锁
 * @param     $lockName
 * @param int $expire
 * @return int
 */
function incrLock($lockName, $expire = 10)
{
    $redis = redis();
    $key = 'INCLOCK:' . $lockName;
    $re = $redis->incr($key);
    if ($re == 1) {
        $redis->expire($key, $expire);
    }
    return $re;
}


/**
 * 验证上传图片有效性
 * @param $fileInfo
 * @return bool|array
 */
function check_file($file, $max_size = 20971520)
{
    if (empty($file)) {
        return ['code' => 0, 'msg' => __('Enter content or upload an image')];
    }

    $fileInfo = [
        'name'     => $file->getUploadName(),
        'suffix'   => $file->getUploadExtension(),
        'tmp_name' => $file->getRealPath(),
        'type'     => $file->getUploadMineType(),
        'getSize'  => $file->getSize(),
        'is_image' => 0,
        'code'     => 1,
    ];
    if ($fileInfo['getSize'] > $max_size) {
        return ['code' => 0, 'msg' => __('Upload files cannot exceed 20M')];
    }
    $suffix = strtolower($fileInfo['suffix']);
    $mimetypeArr = ['jpg', 'png', 'bmp', 'jpeg', 'gif', 'webp', 'rar', 'wav', 'mp4', 'mp3', 'webm', 'aac'];
    //验证文件后缀
    if (!in_array($suffix, $mimetypeArr)) {
        return ['code' => 0, 'msg' => __('File format not supported')];
    }
    //验证是否为图片文件
    if (in_array(
            $fileInfo['type'],
            ['image/gif', 'image/jpg', 'image/jpeg', 'image/bmp', 'image/png', 'image/webp']
        ) || in_array(
            $suffix,
            ['gif', 'jpg', 'jpeg', 'bmp', 'png', 'webp']
        )) {
        try {
            $imgInfo = getimagesize($fileInfo['tmp_name']);
            if (!$imgInfo || !isset($imgInfo[0]) || !isset($imgInfo[1])) {
                return ['code' => 0, 'msg' => __('File format not supported')];
            }
        } catch (Throwable $exception) {
            error_log_out($exception);
        }
        $fileInfo['is_image'] = 1;
    }
    return $fileInfo;
}


//获取配置
function get_site_config($name)
{
    $value = Db::name('config')
//        ->cache('config:' . $name, 7200, 'small_data_config')
        ->where('name', $name)->value('value');
    if (!$value && $value != 0) {
        log('找不到配置值:' . $name, 'error');
        throw new \Exception('找不到配置');
    }
    return $value;
}


/**
 * 清空用户的信息相关缓存
 * @param string $user_id 为0清空所有用户的信息相关缓存
 * @return void
 */
function clear_cache($user_id)
{
    cache("user:$user_id", null);
    cache_clear('small_data_user_' . $user_id);
}

/**
 * rabbitmq 同步投递
 * @param \Workbunny\WebmanRabbitMQ\FastBuilder $builder
 * @param                                       $body
 * @param                                       $data user_id 用户id; action 动作; 这2个参数都是记录日志用的
 * @param                                       $headers
 * @return bool
 */
function mq_sync_publish(
    $builder,
    string $body,
    $data = [],
    ?array $headers = null
): bool {
    // 兼容 webman-rabbitmq 1.x（csgo_console / csgo_pay）与 3.x（csgo_api）：
    // 3.x 的 Builder 基于 BuilderConfig，提供 getBuilderConfig()；1.x 的 FastBuilder 提供 getMessage()。
    // 两个分支的类名均在运行时解析，未安装的一方不会触发自动加载。
    $isV3 = method_exists($builder, 'getBuilderConfig');

    $exchangeType = $isV3
        ? $builder->getBuilderConfig()->getExchangeType()
        : $builder->getMessage()->getExchangeType();

    if (($exchangeType !== \Workbunny\WebmanRabbitMQ\Constants::DELAYED and $headers['x-delay'] ?? 0) or
        ($exchangeType === \Workbunny\WebmanRabbitMQ\Constants::DELAYED and !($headers['x-delay'] ?? 0))
    ) {
        throw new \Workbunny\WebmanRabbitMQ\Exceptions\WebmanRabbitMQException('Invalid publish. ');
    }

    if ($isV3) {
        $config = $builder->getBuilderConfig();
        $config->setBody($body);
        if ($headers !== null) {
            $config->setHeaders(array_merge($config->getHeaders(), $headers));
        }
    } else {
        $message = $builder->getMessage();
        $message->setBody($body);
        if ($headers !== null) {
            $message->setHeaders(array_merge($message->getHeaders(), $headers));
        }
    }

    $user_id = $data['user_id'] ?? 'none';
    $action = $data['action'] ?? 'default';
    // 循环投递3次都失败就不投递了
    $i = 0;
    $push_res = false;
    do {
        if ($i >= 3) {
            $msg = 'mq任务投递异常,投递3次都未成功,放弃投递';
            \support\Log::error($msg . ',user_id:' . $user_id);
            try {
                Db::name('run_log')->insert([
                    'user_id' => $user_id,
                    'action'  => $action,
                    'msg'     => $msg,
                ]);
            } catch (\Throwable $throwable) {
                error_log_out($throwable);
                \support\Log::error(sprintf('%s,db入库操作失败, exception_msg:%s', $action, $throwable->getMessage()));
            }
            break;
        }
        try {
            if ($isV3) {
                // 3.x：从连接池借连接，由 Builder 自行声明交换机/队列并投递
                $push_res = \Workbunny\WebmanRabbitMQ\ConnectionsManagement::action(
                    function ($connection) use ($builder, $config) {
                        return $builder->publish($connection, $config);
                    },
                    $builder->getConnectionName()
                );
            } else {
                $conn = new \Workbunny\WebmanRabbitMQ\SyncConnection();
                $push_res = $conn->publish($message);
            }
            if (getenv('app_server') == 'test' || getenv('app_server') == 'dev') {
                \support\Log::error(sprintf('%s, user_id:%s, 投递任务结果:%s', $action, $user_id, ($push_res ? '成功' : '失败')));
            }
        } catch (\Throwable $throwable) {
            error_log_out($throwable);
            \support\Log::error(
                sprintf(
                    '%s, user_id:%s, 投递操作失败, exception_msg:%s',
                    $action,
                    $user_id,
                    $throwable->getMessage()
                )
            );
        } finally {
            // 1.x 需要显式关闭同步连接；3.x 的连接由连接池回收
            if (isset($conn) && $conn instanceof \Workbunny\WebmanRabbitMQ\SyncConnection) {
                $conn->close();
                unset($conn);
            }
        }
        $i++;
    } while (!$push_res);
    return $push_res;
}

/**
 * 报错信息输出到mongodb
 * @param Throwable $e
 * @return void
 */
function error_log_out(Throwable $e, $data = [])
{
    try {
        if ($e instanceof \app\common\exception\ApiException ||
            $e instanceof \support\exception\BusinessException
        ) {
            return;
        }
        $errorData['dir'] = basename(dirname(__DIR__));
        $errorData['error_message'] = $e->getMessage();
        $errorData['error_trace'] = explode("\n", $e->getTraceAsString());
        $errorData['file'] = str_replace(dirname(__DIR__), '', $e->getFile());
        $errorData['line'] = $e->getLine();
        $errorData['create_time'] = datetime();
        $LogData = array_merge($errorData, $data);
        \support\Log::error('', $LogData);
        Db::connect('mongo')->name('error_log')->insert($LogData);
    } catch (Throwable $e) {
        \support\Log::error('mongodb写错误日志报错' . $e->getMessage());
    }
}

function getOrderNo($prefix = 'B')
{
    $orderNo = $prefix . date('ymdhis') . substr((string)(microtime(true) * 10000), -4) . Random::numeric(2);
    return $orderNo;
}

function get_user_currency($user_id)
{
    if (cache('?currency:' . $user_id)) {
        return cache('currency:' . $user_id);
    }
    $currency = Db::name('user_business')->where('id', $user_id)->value('currency');
    cache('currency:' . $user_id, $currency, 86400);
    return $currency;
}

function get_rate_amount($amount, $currency = 'usd')
{
    if ($currency == 'rub') {
        $rate = get_site_config('usd_rub');
        return bcmul($amount, $rate, 2);
    }
    return $amount;
}

function createCode($user_id)
{
    $source_string = 'E5FCDG3HQA4B1NOPIJ2RSTUV67MWX89KLYZ';
    $num = $user_id;
    $code = '';
    while ($num > 0) {
        $mod = $num % 35;
        $num = ($num - $mod) / 35;
        $code = $source_string[$mod] . $code;
    }
    if (empty($code[3])) {
        $code = str_pad($code, 6, '0', STR_PAD_LEFT);
    }
    return $code;
}

/*
 * 获取随机码
 */
function getCodeStr($len = 10)
{
    $code = ''; //保存生成的code码
    $char = 'ABCDEFGHJKLMNPQRSTUVWXYZ'; //24个字符
    $char2 = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'; //32个字符
    $data[0] = $char[mt_rand(0, 23)]; //值为A~Z
    $data[1] = strtoupper(dechex(Date('m', time()))); //值为1~C
    $data[2] = Date('d', time()); //值为1~31
    $data[3] = substr(time(), -5); //时间戳后5位
    $data[4] = substr(microtime(), 2, 5); //值为微秒的小数点后5位
    $data[5] = sprintf('%02d', rand(0, 99)); //值为0~99
    $str = implode('', $data); //合并为字符串
    $bin = substr(md5($str), 0, 30); //16字节的二进制数据
    for ($i = 0; $i < $len; $i++) {
        $a8 = ord($bin[$i]); //$a8保存前8字节的循环数据
        $b8 = ord($bin[$i + $len]); //$b8保存后8字节的循环数据
        $index = ($a8 ^ $b8) - $a8 & 0x1F; //0x1F表示31，即$index的范围为0~31
        $code .= $char2[$index]; //根据下标取出$char2中字符串
    }
    return $code;
}

/**
 * 对查询结果集进行排序
 * @param array  $lists     查询结果
 * @param string $sortField 排序的字段名
 * @param array  $sortBy    排序类型
 *                          asc正向排序 desc逆向排序 nat自然排序
 * @return array|bool
 */
function listsSort($lists, $sortField, $sortBy = 'asc')
{
    if (is_array($lists)) {
        $refer = $resultSet = array();
        foreach ($lists as $key => $list) {
            $refer[$key] = &$list[$sortField];
        }
        switch ($sortBy) {
            case 'asc': // 正向排序
                asort($refer);
                break;
            case 'desc':// 逆向排序
                arsort($refer);
                break;
            case 'nat': // 自然排序
                natcasesort($refer);
                break;
        }
        foreach ($refer as $key => $val) {
            $resultSet[] = &$lists[$key];
        }
        return $resultSet;
    }
    return false;
}

/**
 * 获取机器人头像
 * @return string
 * @throws Exception
 */
function getRobotAvatar()
{
    $str = config('site.default_avatar_path', '/system/avatar/');
    $num = config('site.default_avatar_name', 48);
    return $str . str_pad(rand(1, $num), 2, 0, STR_PAD_LEFT) . '.png';
}

function add_amount_goods($amount)
{
    $goodsData = [
        'category_id'      => 0,
        'name'             => ' ',
        'market_hash_name' => ' ',
        'name_ru'          => ' ',
        'image'            => '/system/image/amount.png',
        'origin_image'     => '/system/image/amount.png',
        'original_price'   => $amount,
        'pay_price'        => $amount,
        'show_price'       => $amount,
        'status'           => 1,
        'is_jkb'           => 1,
        'color'            => 1
    ];
    $goods_id = Db::name('goods')->insertGetId($goodsData);
    return $goods_id;
}
