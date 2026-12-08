<?php

namespace app\common\service;

use support\Log;

class Common
{
    /**
     * @param $dir
     * @param $file_name_prefix
     * @return void
     */
    public static function clearHistoryExportFile($dir,$file_name_prefix)
    {
        try {
            $files = scandir($dir);
            foreach ($files as $file) {
                if (strpos($file, $file_name_prefix) === 0) {
                    $file_time = strtotime(substr($file, strlen($file_name_prefix), 19));
                    if ($file_time < (time() - 3600)) {
                        unlink($dir . '/' . $file);
                    }
                }
            }
        }catch (\Throwable $throwable){
            Log::error("清理历史导出文件出错, ".$throwable->getMessage());
        }
    }
}