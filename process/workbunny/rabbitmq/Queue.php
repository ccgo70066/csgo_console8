<?php

declare(strict_types=1);

namespace process\workbunny\rabbitmq;

/**
 * 队列拓扑注册表（单一事实来源）
 *
 * ⚠️ 命名红线：队列名 / 交换机名 / 路由键 / consumer tag 都必须与 webman-rabbitmq 1.x
 * 的 FastBuilder 完全一致。1.x 的推导规则是 str_replace('\\', '.', get_called_class())，
 * 即「完整类名把反斜杠换成点」，所以这里的 name() 必须是 process.workbunny.rabbitmq.<类名>。
 * 否则灰度期新旧消费者操作的不是同一个队列，会丢消息。
 *
 * 约定：延迟队列的类名统一以 BuilderDelayed 结尾，delayed 属性由此推导，避免两处维护。
 */
enum Queue: string
{
    case AutoAnchorDayStatistics      = 'AutoAnchorDayStatisticsBuilderDelayed';
    case AutoAnchorStatistics         = 'AutoAnchorStatisticsBuilderDelayed';
    case AutoCheckRecoveryOrder       = 'AutoCheckRecoveryOrderBuilderDelayed';
    case AutoOpen                     = 'AutoOpenBuilderDelayed';
    case BatchCreateRecoveryOrder     = 'BatchCreateRecoveryOrderBuilderDelayed';
    case FreeBox                      = 'FreeBox';
    case Invite                       = 'InviteBuilderDelayed';
    case OrderSuccess                 = 'OrderSuccess';
    case RollStart                    = 'RollStartBuilderDelayed';
    case SendToPromotion              = 'SendToPromotion';
    case SyncGoodsPrice               = 'SyncGoodsPriceBuilderDelayed';
    case SyncRollDate                 = 'SyncRollDateBuilderDelayed';
    case SystemDailyNewspaper         = 'SystemDailyNewspaperBuilderDelayed';

    /**
     * 队列/交换机/路由键名称：process.workbunny.rabbitmq.<类名>
     */
    public function name(): string
    {
        return self::NAMESPACE_PREFIX . $this->value;
    }

    /**
     * Builder 类名
     *
     * @return class-string<BaseQueueBuilder>
     */
    public function builderClass(): string
    {
        return __NAMESPACE__ . '\\' . $this->value;
    }

    /**
     * 是否为延迟队列（x-delayed-message + x-delay 头）
     */
    public function delayed(): bool
    {
        return str_ends_with($this->value, 'BuilderDelayed');
    }

    /**
     * 实例化对应消费者 Builder（3.x 的 Builder 很轻，按需 new 即可）
     */
    public function builder(): BaseQueueBuilder
    {
        $class = $this->builderClass();
        return new $class();
    }

    public const NAMESPACE_PREFIX = 'process.workbunny.rabbitmq.';

    /**
     * 由 Builder 类名反查队列（消费者基类构造时使用）
     */
    public static function fromBuilderClass(string $builderClass): self
    {
        $short = substr($builderClass, (int)strrpos($builderClass, '\\') + 1);
        return self::from($short);
    }
}
