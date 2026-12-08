<?php

/**
 * @desc   ExceptionHandler
 * @author Tinywan(ShaoBo Wan)
 * @email  756684177@qq.com
 * @date   2022/3/6 14:08
 */
declare(strict_types=1);

namespace app\common\exception;

use support\exception\BusinessException;
use Throwable;
use Tinywan\ExceptionHandler\Handler;
use Webman\Http\Request;
use Webman\Http\Response;

class ApiExceptionHandler extends Handler
{
    /** @var int */
    protected int $code = 1;

    /**
     * @param Request   $request
     * @param Throwable $exception
     * @return Response
     */
    public function render(Request $request, Throwable $exception): Response
    {
        $this->config = array_merge($this->config,
            config('plugin.tinywan.exception-handler.app.exception_handler', []));


        $this->solveAllException($exception);
        if (getenv('app_debug')) {
            $this->addRequestInfoToResponse($request);
            $this->addDebugInfoToResponse($exception);
        }
        $this->triggerNotifyEvent($exception);
        $this->triggerTraceEvent($exception);

        $this->code = $exception->getCode();
        if ($exception instanceof OperationFastException || $exception instanceof ApiException || $exception instanceof BusinessException) {
            $this->errorMessage = $exception->getMessage();
        }else{
            error_log_out($exception);
            $this->errorMessage =  __('Server error') ;
        }
        return $this->buildResponse();
    }

    /**
     * 构造 Response.
     *
     * @return Response
     */
    protected function buildResponse(): Response
    {
        $bodyKey = array_keys($this->config['body']);
        $responseBody = [
                $bodyKey[0] ?? 'code' => $this->code,
                $bodyKey[1] ?? 'msg'  => $this->errorMessage,
                $bodyKey[2] ?? 'data' => $this->responseData,
        ];

        $header = array_merge(['Content-Type' => 'application/json;charset=utf-8'], $this->header);
        return new Response(200, $header, json_encode($responseBody));
    }

}

    
