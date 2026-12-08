<?php

declare(strict_types=1);

namespace process;

use app\queue\Consumer;
use Redis;
use support\Container;
use support\Log;
use Throwable;
use Workerman\Timer;

/**
 * 裸 Redis list 队列消费进程
 *
 * 按 config/queue.php 配置的 prefix + 队列名 BRPOP 弹出普通 list（如 queue:gift_test），
 * json_decode 后分派给对应消费者类（实现 app\queue\Consumer 接口）。
 * 消费失败或报文非法时，把原始报文转投到 {队列key}:failed，等待人工重放。
 */
class QueueList
{
    /**
     * 完整队列 key => 消费者类名
     * @var array<string, string>
     */
    protected array $handlers = [];

    /**
     * @var Redis
     */
    protected $redis;

    protected int $timeout = 1;

    protected int $batch = 200;

    protected string $failedSuffix = ':failed';

    public function onWorkerStart()
    {
        $config = (array)config('queue');
        $this->timeout = max(1, (int)($config['timeout'] ?? 1));
        $this->batch = max(1, (int)($config['batch'] ?? 200));
        $this->failedSuffix = (string)($config['failed_suffix'] ?? ':failed');
        $prefix = (string)($config['prefix'] ?? 'queue:');
        foreach ((array)($config['queues'] ?? []) as $name => $class) {
            if (!is_a($class, Consumer::class, true)) {
                Log::error('队列消费者类未实现 ' . Consumer::class . ' 接口', ['queue' => $name, 'class' => $class]);
                continue;
            }
            $this->handlers[$prefix . $name] = $class;
        }
        if (!$this->handlers) {
            Log::error('裸 list 队列消费者进程未加载到任何队列，请检查 config/queue.php');
            return;
        }
        // 定时器间隔与 BRPOP 阻塞时长一致：无消息时正好阻塞一个周期，不空转
        Timer::add($this->timeout, [$this, 'tick']);
        Log::info('裸 list 队列消费者进程启动', ['queues' => array_keys($this->handlers)]);
    }

    /**
     * 每个周期先阻塞取一条，取到后把当前积压一次性取完
     */
    public function tick()
    {
        $keys = array_keys($this->handlers);
        try {
            for ($i = 0; $i < $this->batch; $i++) {
                $item = $i === 0 ? $this->brPop($keys) : $this->lPopAny($keys);
                if (!$item) {
                    return;
                }
                $this->dispatch($item[0], $item[1]);
            }
        } catch (Throwable $e) {
            error_log_out($e, ['action' => 'queue_list_tick', 'keys' => $keys]);
            // 连接可能已断开，销毁后下个周期重连
            unset($this->redis);
        }
    }

    /**
     * @param array $keys
     * @return array|null [队列key, 原始报文]
     */
    protected function brPop(array $keys): ?array
    {
        $result = $this->connection()->brPop($keys, $this->timeout);
        return $result ? [(string)$result[0], (string)$result[1]] : null;
    }

    /**
     * 非阻塞依次尝试各队列，用于取完积压
     * @param array $keys
     * @return array|null [队列key, 原始报文]
     */
    protected function lPopAny(array $keys): ?array
    {
        foreach ($keys as $key) {
            $raw = $this->connection()->lPop($key);
            if ($raw !== false && $raw !== null) {
                return [$key, (string)$raw];
            }
        }
        return null;
    }

    /**
     * @param string $key   队列 key
     * @param string $raw   原始报文
     */
    protected function dispatch(string $key, string $raw)
    {
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            $this->toFailed($key, $raw, '报文非 json 对象/数组：' . json_last_error_msg());
            return;
        }
        try {
            Container::get($this->handlers[$key])->consume($data);
        } catch (Throwable $e) {
            error_log_out($e, ['action' => 'queue_list_consume', 'key' => $key, 'raw' => $raw]);
            $this->toFailed($key, $raw, $e->getMessage());
        }
    }

    /**
     * 原始报文转投失败队列，保留现场便于人工重放
     * @param string $key
     * @param string $raw
     * @param string $reason
     */
    protected function toFailed(string $key, string $raw, string $reason)
    {
        $package = json_encode([
            'key'       => $key,
            'raw'       => $raw,
            'reason'    => $reason,
            'failed_at' => datetime(),
        ], JSON_UNESCAPED_UNICODE);
        try {
            $this->connection()->rPush($key . $this->failedSuffix, $package);
        } catch (Throwable $e) {
            error_log_out($e, ['action' => 'queue_list_failed_write', 'package' => $package]);
            unset($this->redis);
        }
    }

    /**
     * 复用长连接，断链由 tick 捕获异常后销毁重连
     * @return Redis
     */
    protected function connection(): Redis
    {
        if (!isset($this->redis)) {
            $config = (array)config('redis.default');
            $redis = new Redis();
            $redis->connect((string)$config['host'], (int)$config['port']);
            if (!empty($config['password'])) {
                $redis->auth((string)$config['password']);
            }
            $redis->select((int)($config['database'] ?? 0));
            // 读超时必须大于 BRPOP 阻塞时长，否则 phpredis 会抛 read error on connection
            $redis->setOption(Redis::OPT_READ_TIMEOUT, (float)($this->timeout + 5));
            $this->redis = $redis;
        }
        return $this->redis;
    }
}
