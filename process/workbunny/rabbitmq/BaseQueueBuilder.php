<?php

declare(strict_types=1);

namespace process\workbunny\rabbitmq;

use Workbunny\WebmanRabbitMQ\Builders\QueueBuilder;

/**
 * 队列消费者基类（适配 webman-rabbitmq 3.x）
 *
 * 3.x 取消了 FastBuilder，队列/交换机/路由键不再由构造器自动推导。拓扑统一由
 * Queue 枚举提供，子类只需实现 queue() 声明自己是哪个队列，并实现 handler() 写业务。
 *
 * ⚠️ 命名必须与 1.x 完全一致，否则灰度期新旧消费者操作的不是同一个队列，存量消息会丢失。
 */
abstract class BaseQueueBuilder extends QueueBuilder
{
    /**
     * 是否延迟队列（由 Queue 枚举写入，子类不要覆盖）
     */
    protected bool $delayed = false;

    /**
     * 是否允许重投（与 1.x 默认一致）
     */
    protected bool $isRequeue = true;

    /**
     * 由类名反查队列注册项：消费者无需重复声明拓扑
     */
    protected function queue(): Queue
    {
        return Queue::fromBuilderClass(static::class);
    }

    public function __construct()
    {
        $queue = $this->queue();
        $name = $queue->name();

        $this->delayed = $queue->delayed();

        // 必须在父类构造前完成 queueConfig 赋值，父类构造器会立即读取它
        $this->exchangeName = $name;
        $this->queueConfig = [
            'name'           => $name,
            'delayed'        => $this->delayed,
            'prefetch_count' => 0,
            'prefetch_size'  => 0,
            'is_global'      => false,
            'routing_key'    => $name,
            'is_requeue'     => $this->isRequeue,
        ];

        parent::__construct();
    }

    /**
     * 兼容 webman-rabbitmq 1.x 的 FastBuilder::instance()
     *
     * 业务代码（含同步到 csgo_console / csgo_pay 的共用层）大量使用 X::instance()，
     * 3.x 没有该方法，这里以静态工厂兜住，避免逐个改动调用点。
     */
    public static function instance(): static
    {
        return new static();
    }

    /**
     * webman-rabbitmq 的 builder 命令模板（本项目不使用命令生成，返回空串占位）
     */
    public static function classContent(string $namespace, string $className, bool $isDelay, string $connection = 'default'): string
    {
        return '';
    }
}
