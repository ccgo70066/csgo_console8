<?php

namespace app\common\exception;

class ApiException extends \Exception
{
    public function __construct($message = "", $code = 402, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
