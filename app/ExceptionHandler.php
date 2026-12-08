<?php
namespace app;

use Max\VarDumper\Abort;
use Max\VarDumper\AbortHandler;
use support\exception\Handler;
use Throwable;
use Webman\Http\Request;
use Webman\Http\Response;

class ExceptionHandler extends Handler
{
    use AbortHandler;

    public function render(Request $request, Throwable $exception): Response
    {
        if ($exception instanceof Abort) {
            return \response($this->convertToHtml($exception));
        }
        return parent::render($request, $exception);
    }
}
