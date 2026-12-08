<?php

declare (strict_types=1);
// +----------------------------------------------------------------------
// | swiftAdmin 极速开发框架 [基于WebMan开发]
// +----------------------------------------------------------------------
// | Copyright (c) 2020-2030 http://www.swiftadmin.net
// +----------------------------------------------------------------------
// | swiftAdmin.net High Speed Development Framework
// +----------------------------------------------------------------------
// | Author: meystack <coolsec@foxmail.com> Apache 2.0 License
// +----------------------------------------------------------------------
namespace app\common\library;

use app\common\exception\ApiException;
use app\common\model\system\Attachment;
use app\common\validate\system\UploadFile;
use system\Http;
use think\facade\Db;
use util\Ffmpeeg;
use util\minio\Minio;
use Webman\Event\Event;

/**
 * UPLOAD文件上传类
 */
define('DS', DIRECTORY_SEPARATOR);

class Upload
{
    /**
     * @var object 对象实例
     */
    protected static $instance = null;

    /**
     * 文件类型
     */
    protected $fileClass;

    /**
     * 文件名称
     */
    protected $filename;

    /**
     * 文件保存路径
     */
    protected $filepath;

    /**
     * 文件全路径名称
     */
    protected $resource;

    /**
     * 附件信息
     */
    protected $fileInfo = [];

    /**
     * 图形对象实例
     */
    protected $Images;

    /**
     * 错误信息
     */
    protected $_error = '';

    /**
     * 配置文件
     */
    protected $config = [];

    /**
     * 类构造函数
     * class constructor.
     */
    public function __construct()
    {
        $this->Images = new Images();
        if ($config = saenv('upload', true)) {
            $this->config = array_merge($this->config, $config);
        }
    }

    /**
     * 初始化
     * @access public
     * @param array $options 参数
     * @return self
     */
    public static function instance(array $options = [])
    {
        if (is_null(self::$instance)) {
            self::$instance = new static($options);
        }

        // 返回实例
        return self::$instance;
    }

    /**
     * 文件上传
     * @return array|false
     * @throws \Exception
     */
    public function upload($dir = '', $upload_file = false)
    {
        $param = request()->all();
        $action = input('action');
        if (!$upload_file) {
            $file = request()->file('file') ?: request()->file('file0');
        }else {
            $file = $upload_file;
        }

        if (!$file || !$file->isValid()) {
            $this->setError(__('No results were found'));
            return false;
        }
        if ($file->getSize() > 20971520 && $file->getUploadExtension() <> 'apk') {
            $this->setError(__('Upload files cannot exceed 20M'));
            return false;
        }

        if (!$this->fileFilter($file)) {
            $this->setError($this->_error);
            return false;
        }
        $md5 = md5_file($file->getPathname());
        //前端bug,重复上传
        if (input('scene') == 8 || input('scene') == 9) {
            $exist = Db::name('attachment')->where('sha1', $md5)->find();
            if ($exist) {
                return $this->success('', $exist['url'], ['duration' => $exist['duration'],'repeat'=>1]);
            }
        }

        if ($action == 'marge') {
            return $this->multiMarge($param);
        }else {
            if (isset($param['chunkId']) && $param['chunkId']) {
                return $this->multiPartUpload($file, $param);
            }else {
                try{
                    $this->getFileSavePath($file, $dir);
//                    $file->move($this->resource);
                }catch (\Exception $e){
                    $this->setError($e->getMessage());
                    return false;
                }

                Event::emit('uploadFileAfter', [
                    'fileName' => $this->filename,
                    'resource' => $this->resource
                ]);

                /**
                 * 过滤gif文件
                 */
                if ($this->fileClass == "images" && !str_contains($file->getUploadExtension(), 'gif')) {
                    if ($this->config['upload_water']) {
                        $this->Images->waterMark($this->resource, $this->config);
                    }
                    if ($this->config['upload_thumb']) {
                        $this->Images->thumb(public_path() . '/' . $this->filepath, $this->filename, $this->config);
                    }
                }

                if ($file->getUploadExtension() == 'apk') {
                    $UploadName = substr($file->getUploadName(), 0, strrpos($file->getUploadName(), "."));
                }else {
                    $UploadName = $md5 . rand(100, 999);
                }


                $minio = new Minio();
                $save_url = $dir . '/' . $UploadName . '.' . $file->getUploadExtension();
                if ($dir == 'pay/way') {
                    if (stripos($file->getUploadName(), " ") !== false) {
                        return $this->error(__('There are space characters in the file name'));
                    }
                    $save_url = $dir . '/' . $file->getUploadName();
                }
                $upload = $minio->putObject($file->getRealPath(), $save_url, $file->getUploadMineType());
                if (str_contains('avi,mp4', $file->getUploadExtension())) {
                    $ffmpeeg = new Ffmpeeg();
                    $cover_url = $save_url . '.jpg';
                    if (input('scene') == 8 && $ffmpeeg->generateVideoCover($file->getRealPath(), $file->getRealPath() . '.jpg', 1, 432, 768)) {
                        $extend = ['duration' => $ffmpeeg->getDuration($file->getRealPath())];
                        $minio->putObject($file->getRealPath() . '.jpg', $cover_url, 'image/jpeg');
                    } elseif ($ffmpeeg->generateVideoCover($file->getRealPath(), $file->getRealPath() . '.jpg')) {
                        $extend = ['duration' => $ffmpeeg->getDuration($file->getRealPath())];
                        $minio->putObject($file->getRealPath() . '.jpg', $cover_url, 'image/jpeg');
                    }
                }
                if (!$upload || $upload['code'] <> 200) {
                    throw new ApiException(__('upload_failed'));
                }
                $this->attachment_save($file, $upload['url'], $md5, $extend ?? []);
                return $this->success('', $upload['url'], $extend ?? ['data' => ['url' => cdnurl($upload['url'])], 'errno' => 0]);
            }
        }
    }


    /**
     * 分片上传
     * @param object $file
     * @param array  $params
     * @return array|false
     */
    public function multiPartUpload(object $file, array $params = [])
    {
        $index = $params['index'];
        $chunkId = $params['chunkId'];
        $chunkName = $chunkId . '_' . $index . '.part';

        // 校验分片名称
        if (!preg_match('/^[0-9\-]/', $chunkId)) {
            $this->setError(__('file_info_error'));
            return false;
        }

        $this->getFileSavePath($file);
        $chunkSavePath = root_path('runtime/chunks');
        $this->resource = $chunkSavePath . $chunkName;
        if (!$file->move($this->resource)) {
            $this->setError(__('check_server_permission'));
            return false;
        }

        $fileStream = [
            'index'    => $index,
            'fileName' => sha1($chunkId),
            'fileExt'  => $params['fileExt'],
            'filePath' => $this->filepath,
            'resource' => $this->resource
        ];

        Event::emit('uploadFileMultipart', $fileStream);
        return $this->success(__('chunk_upload_success'), '', [
            'chunkId' => $chunkId,
            'index'   => intval($index)
        ]);
    }

    /**
     * 分片合并
     * @param array $params
     * @return array|false
     */
    public function multiMarge(array $params = [])
    {
        $chunkId = $params['chunkId'];
        $source = $params['source'];
        $fileExt = $params['fileExt'];
        $fileSize = $params['fileSize'];
        $chunkCount = $params['chunkCount'];
        $mimeType = $params['mimeType'];

        if (!preg_match('/^[0-9\-]/', $chunkId)) {
            $this->setError(__('file_name_error'));
            return false;
        }

        $filePath = root_path('runtime/chunks') . $chunkId;
        if (is_file($filePath)) {
            @unlink($filePath);
        }

        if (!$sourceFile = @fopen($filePath, "wb")) {
            $this->setError(__('file_rw_error'));
            return false;
        }

        try{
            // Acquire an exclusive lock (writer).
            flock($sourceFile, LOCK_EX);
            for ($i = 0; $i < $chunkCount; $i++) {
                $partFile = "{$filePath}_{$i}.part";
                if (is_file($partFile)) {
                    if (!$handle = @fopen($partFile, "rb")) {
                        break;
                    }
                    while ($buff = fread($handle, filesize($partFile))) {
                        fwrite($sourceFile, $buff);
                    }
                    @fclose($handle);
                    @unlink($partFile);
                }
            }

            flock($sourceFile, LOCK_UN);
            @fclose($sourceFile);
            if (filesize($filePath) != $fileSize) {
                throw new \Exception(__('file_exception_reupload'));
            }
        }catch (\Throwable $th){
            $this->setError($th->getMessage());
            return false;
        }

        $newFilePath = $filePath . '.' . $fileExt;
        @rename($filePath, $newFilePath);
        $file = new \Webman\Http\UploadFile($newFilePath, $source, $mimeType, 200);
        if (!$this->fileFilter($file)) {
            $this->setError($this->_error);
            return false;
        }

        try{
            $this->getFileSavePath($file);
            $file->move($this->resource);
        }catch (\Exception $e){
            Event::emit('uploadExceptionDelete', [
                'fileName' => $this->resource
            ]);
            $this->setError($e->getMessage());
            return false;
        }

        $this->attachment($this->resource, $file->getUploadName(), $file->getUploadMineType());

        return $this->success(__('upload_success'), $this->resource, [
            'chunkId' => $params['chunkId'],
            'status'  => 'success',
        ]);
    }

    /**
     * 文件下载函数
     * @param string|null $url
     * @return array|false
     */
    public function download(?string $url = null)
    {
        if (empty($url)) {
            $this->setError(__('download_url_required'));
            return false;
        }

        $fileUrl = htmlspecialchars_decode(urldecode($url));
        $fileUrl = parse_url($fileUrl);
        $urlPath = str_replace('/', '', explode('.', $fileUrl['path']));
        $fileExt = end($urlPath);
        if (!in_array($fileExt, ['jpg', 'png', 'gif', 'jpeg'])) {
            $fileExt = 'jpg';
        }

        $content = Http::get($url);
        $this->filename = uniqid() . '.' . $fileExt;
        $this->filepath = '/' . $this->config['upload_path'] . '/images/' . date($this->config['upload_style']);
        $this->resource = public_path() . $this->filepath . '/' . $this->filename;

        if (!write_file($this->resource, $content)) {
            $this->setError(__('write_file_failed'));
            return false;
        }

        Event::emit('uploadFileAfter', [
            'fileName' => $this->filename,
            'resource' => $this->resource
        ]);

        $this->attachment($this->resource, current($urlPath) . '.' . $fileExt, mime_content_type($this->resource));

        return $this->success(__('upload_success'), $this->resource);
    }

    /**
     * 删除本地文件
     * @return void
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    public function uploadAfterDelete()
    {
        try{
            if (saenv('upload_del')) {
                @unlink($this->resource);
            }
        }catch (\Throwable $th){
        }
    }

    /**
     * 附件数据库保存
     * @param             $file
     * @param string      $source
     * @param string|null $mimeType
     * @return false|void
     */
    public function attachment($file, string $source, ?string $mimeType = null)
    {
        try{
            $file = new \Webman\Http\UploadFile($file, $source, $mimeType, 200);
            $filePath = str_replace('\\', '/', $this->filepath . DS . $this->filename);
            $this->fileInfo = [
                'type'      => $this->fileClass,
                'filename'  => $file->getUploadName(),
                'filesize'  => $file->getSize(),
                'url'       => $filePath,
                'extension' => $file->getUploadExtension(),
                'mimetype'  => $file->getUploadMineType(),
                'user_id'   => request()->cookie('uid') ?? 0,
                'sha1'      => md5_file($file->getPathname()),
            ];
            Attachment::create($this->fileInfo);
        }catch (\Exception $e){
            $this->setError($e->getMessage());
            return false;
        }
    }

    /**
     * 获取文件扩展名
     * @param object $file
     * @return false|mixed|string
     */
    public function getFileExt(object $file)
    {
        $fileExt = $file->getUploadExtension();
        if (empty($fileExt)) {
            $textsName = explode('.', $file->getUploadName());
            return end($textsName);
        }
        return $fileExt;
    }

    /**
     * 验证文件类型
     * @param $file
     * @return bool
     */
    public function fileFilter($file): bool
    {
        $validate = new UploadFile();
        $rules = get_object_vars($validate)['rule'];
        $fileExt = $this->getFileExt($file);
        foreach ($rules as $key => $value) {
            $fileExtArr = explode(',', $value['fileExt']);
            if (in_array(strtolower($fileExt), $fileExtArr)) {
                if ($file->getSize() > $value['fileSize']) {
                    $this->setError(__('file_max_size', ['size' => format_bytes($value['fileSize'])]));
                    return false;
                }
                $this->fileClass = $key;
                break;
            }
        }
        if (in_array($file->getUploadMineType(), ['text/x-php', 'text/html'])) {
            $this->fileClass = null;
        }
        if (is_empty($this->fileClass)) {
            $this->_error = __('forbidden_file_type');
            return false;
        }
        // 未找到类型或验证文件失败
        return !empty($this->fileClass);
    }

    /**
     * @param object      $file
     * @param string|null $dir
     * @return void
     */
    public function getFileSavePath(object $file, ?string $dir = null)
    {
        $this->filename = uniqid() . '.' . strtolower($file->getUploadExtension());
        $this->filepath = DS . $this->config['upload_path'] . DS . ($dir ?: $this->fileClass) . DS . date($this->config['upload_style']);
        $this->resource = public_path() . $this->filepath . DS . $this->filename;
    }

    /**
     * @param string $msg
     * @param string $filePath
     * @param array  $extend
     * @return array
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    public function success(string $msg, string $filePath, array $extend = []): array
    {
        $prefix = cdn_Prefix();
        $filePath = str_replace(public_path(), '', $filePath);
        $filePath = str_replace(['//', '\\'], '/', $filePath);
        if (!empty($prefix)) {
            $filePath = $prefix . $filePath;
        }
        return array_merge(['code' => 1, 'msg' => __($msg), 'url' => $filePath], $extend);
    }

    /**
     * @param       $msg
     * @param array $extend
     * @return array
     */
    public function error($msg, array $extend = []): array
    {
        return array_merge(['code' => 101, 'msg' => __($msg)], $extend);
    }

    /**
     * 获取最后产生的错误
     * @return string
     */
    public function getError(): string
    {
        return $this->_error;
    }

    /**
     * 设置错误
     * @param string $error 信息信息
     */
    protected function setError(string $error)
    {
        $this->_error = $error;
    }

    /*
     * 附件数据库保存
     * @param $file
     */
    public function attachment_save($file, $url, $md5, $extend = [])
    {
        if (input('scene') != 8) {
            return false;
        }
        try{
            $data = [
                'filename'  => basename($url),
                'filesize'  => $file->getSize(),
                'url'       => $url,
                'extension' => $file->getUploadExtension(),
                'mimetype'  => $file->getUploadMineType(),
                'user_id'   => 0,
                'sha1'      => $md5,
            ];
            $data = array_merge($data, $extend);
            Db::name('attachment')->insert($data);
        }catch (\Exception $e){
            $this->setError($e->getMessage());
            return false;
        }
    }

    public function attachment_search($md5)
    {
        $sel = Db::name('attachment')->where('sha1', $md5)->find();
        if ($sel) {
            return $sel['url'];
        }
        return false;
    }


}
