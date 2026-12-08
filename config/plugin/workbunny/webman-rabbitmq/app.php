<?php

declare(strict_types=1);

return [
    'enable' => (bool)(getenv('rabbitmq_switch') ?: true),
    // 日志 LoggerInterface | LoggerInterface::class
    'logger' => null,
];
