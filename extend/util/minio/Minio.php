<?php

namespace util\minio;

use extend\util\minio\Request;
use extend\util\minio\Response;
use support\Log;

//https://blog.csdn.net/gusijin/article/details/125722498
class Minio
{
    const CODE_SUCCESS = 200;
    const CODE_DEL_SUCCESS = 204;

    private $endpoint, $accessKey, $secretKey, $bucket;
    private $multiCurl;
    private $curlOpts = [
        CURLOPT_CONNECTTIMEOUT  => 30,
        CURLOPT_LOW_SPEED_LIMIT => 1,
        CURLOPT_LOW_SPEED_TIME  => 30
    ];
    private static $instance;

    public function __construct()
    {
        $this->multiCurl = curl_multi_init();
        $this->bucket = getenv('minio_bucket');
        $this->endpoint = getenv('minio_endpoint');
        $this->accessKey = getenv('minio_access_key');
        $this->secretKey = getenv('minio_secret_key');
    }

    public function __destruct()
    {
        curl_multi_close($this->multiCurl);
    }

    /**
     * 单例模式 获取实例
     * @return Minio
     */
    public static function getInstance()
    {
        if (self::$instance == null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 获取bucket列表
     * @return array
     */
    public function listBuckets()
    {
        $res = $this->requestBucket('GET', '');
        if ($res && $res['code'] == self::CODE_SUCCESS) {
            $res['data'] = ['bucket' => array_column($res['data']['Buckets']['Bucket'], 'Name')];
            return $res;
        } else {
            return $res;
        }
    }

    /**
     * 获取bucket目录文件信息
     * @param $bucket
     * @return Response
     */
    public function getBucket(string $bucket)
    {
        return $this->requestBucket('GET', $bucket);
    }

    /**
     * 上传文件
     * @param string $file 本地需要上传的全路径文件
     * @param string $uri  保存路径名称
     * @return
     */
    public function putObject(string $file, string $uri, $contentType = '')
    {
        $uri = '/' . ltrim($uri, '/');
        $request = (new Request('PUT', $this->endpoint, $this->bucket . $uri))
            ->setFileContents(fopen($file, 'r'))
            ->setMultiCurl($this->multiCurl)
            ->setCurlOpts($this->curlOpts)
            ->setMimeType($contentType)
            ->sign($this->accessKey, $this->secretKey);
        $res = $this->objectToArray($request->getResponse());
        if (!$res || !isset($res['code']) || $res['code'] <> 200) {
            dump('Minio上传失败');
            dump($res);
            return $res;
        } else {
            return ['code' => 200, 'url' => $uri];
        }
    }

    /**
     * 上传文件v2
     * @param string $file 本地需要上传的全路径文件
     * @param string $uri  保存路径名称
     * @return
     */
    public function putObjectV2(string $file, string $uri, $contentType = '')
    {
        $uri = '/' . ltrim($uri, '/');
        $request = (new Request('PUT', $this->endpoint, $this->bucket . $uri))
            ->setFileContents($file)
            ->setMultiCurl($this->multiCurl)
            ->setCurlOpts($this->curlOpts)
            ->setMimeType($contentType)
            ->sign($this->accessKey, $this->secretKey);
        $res = $this->objectToArray($request->getResponse());
        if (!$res || !isset($res['code']) || $res['code'] <> 200) {
            return $res;
        } else {
            return ['code' => 200, 'url' => $uri];
        }
    }

    /**
     * 获取文件链接
     * @param string $uri 保存路径名称
     * @return string
     */
    public function getObjectUrl(string $uri)
    {
        $uri = '/' . ltrim($uri, '/');
    }


    /**
     * 获取文件类型，header中体现
     * @param string $uri 保存路径名称
     * @return Response code=200为文件存在
     */
    public function getObjectInfo(string $uri)
    {
        $uri = '/' . ltrim($uri, '/');
        $request = (new Request('HEAD', $this->endpoint, $this->bucket . $uri))
            ->setMultiCurl($this->multiCurl)
            ->setCurlOpts($this->curlOpts)
            ->sign($this->accessKey, $this->secretKey);

        return $this->objectToArray($request->getResponse());
    }

    /**
     * 获取文件 ，data返回二进制数据流
     * @param string $uri 保存路径名称
     * @param null   $resource
     * @param array  $headers
     * @return Response
     */
    public function getObject(string $uri)
    {
        $uri = '/' . ltrim($uri, '/');

        $request = (new Request('GET', $this->endpoint, $this->bucket . $uri))
            ->setMultiCurl($this->multiCurl)
            ->setCurlOpts($this->curlOpts)
            ->sign($this->accessKey, $this->secretKey);

        return $this->objectToArray($request->getResponse());
    }

    /**
     * 删除文件
     * @param string $uri 保存路径名称
     * @return bool true删除成功，false删除失败
     */
    public function deleteObject(string $uri)
    {
        $uri = '/' . ltrim($uri, '/');
        $request = (new Request('DELETE', $this->endpoint, $this->bucket . $uri))
            ->setMultiCurl($this->multiCurl)
            ->setCurlOpts($this->curlOpts)
            ->sign($this->accessKey, $this->secretKey);

        $res = $this->objectToArray($request->getResponse());

        if ($res['code'] == self::CODE_DEL_SUCCESS) {
            return true;
        }

        return false;
    }


    /**
     * bucket目录请求
     * @param string $method
     * @param string $bucket
     * @param array  $headers
     * @return mixed
     */
    protected function requestBucket(string $method = 'GET', string $bucket = '')
    {
        $request = (new Request($method, $this->endpoint, $bucket))
            ->setMultiCurl($this->multiCurl)
            ->setCurlOpts($this->curlOpts)
            ->sign($this->accessKey, $this->secretKey);

        return $this->objectToArray($request->getResponse());
    }

    /**
     * 对象转数组
     * @param $object
     * @return mixed
     */
    private function objectToArray($object)
    {
        $arr = is_object($object) ? get_object_vars($object) : $object;
        $returnArr = [];
        foreach ($arr as $key => $val) {
            $val = (is_array($val)) || is_object($val) ? $this->objectToArray($val) : $val;
            $returnArr[$key] = $val;
        }
        return $returnArr;
    }

}
