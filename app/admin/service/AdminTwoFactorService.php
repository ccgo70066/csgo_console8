<?php

namespace app\admin\service;

use app\common\model\system\Admin;
use util\GoogleAuthenticator;

/**
 * 后台登录二次验证（TOTP，兼容 Google Authenticator、Microsoft Authenticator 等验证器）
 * 数据落在 aa_admin 表：two_factor_secret 存 base32 密钥，two_factor_time 存绑定成功时间；
 * 只生成了密钥但未绑定（首次登录尚未扫码确认）时密钥不生效，下次登录会重新下发，避免遗留半成品绑定。
 * 总开关取 .env 的 admin_2fa，仅显式配置为 0 时关闭，未配置视为开启。
 */
class AdminTwoFactorService
{
    /**
     * 动态口令时间窗口（秒），与验证器默认值保持一致
     */
    const PERIOD = 30;

    /**
     * 动态口令位数
     */
    const CODE_LENGTH = 6;

    /**
     * 允许漂移的时间窗口数（前后各 3 个窗口，容忍与服务端 90 秒的时钟差）
     */
    const DISCREPANCY = 3;

    /**
     * 待验证会话键名
     */
    const PENDING_SESSION = 'AdminTwoFactor';

    /**
     * 待验证会话有效期（秒）
     */
    const PENDING_EXPIRE = 600;

    /**
     * 待验证阶段允许的口令错误次数
     */
    const MAX_ERROR = 5;

    /**
     * 二次验证开关是否开启
     * @return bool
     */
    public static function enabled(): bool
    {
        $switch = getenv('admin_2fa');

        // 未配置时默认开启
        if ($switch === false || $switch === null || $switch === '') {
            return true;
        }

        return intval(trim($switch)) === 1;
    }

    /**
     * 是否已完成绑定
     * @param array|\think\Model $admin 管理员数据
     * @return bool
     */
    public static function isBound($admin): bool
    {
        return !empty($admin['two_factor_secret']) && !empty($admin['two_factor_time']);
    }

    /**
     * 获取密钥，未生成过则生成并落库
     * @param int   $adminId 管理员ID
     * @param bool  $refresh 是否强制重新生成
     * @return string
     * @throws \Exception
     */
    public static function getSecret(int $adminId, bool $refresh = false): string
    {
        $secret = $refresh ? '' : self::secret($adminId);
        if (empty($secret)) {
            $secret = (new GoogleAuthenticator())->createSecret(16);
            self::save($adminId, ['two_factor_secret' => $secret]);
        }

        return $secret;
    }

    /**
     * 首次登录绑定前重新下发密钥
     * @param int $adminId 管理员ID
     * @return string
     * @throws \Exception
     */
    public static function refreshSecret(int $adminId): string
    {
        return self::getSecret($adminId, true);
    }

    /**
     * 读取已存在的密钥
     * @param int $adminId 管理员ID
     * @return string
     */
    public static function secret(int $adminId): string
    {
        return (string)Admin::where('id', $adminId)->value('two_factor_secret');
    }

    /**
     * 绑定生效
     * @param int $adminId 管理员ID
     * @return bool
     */
    public static function markBound(int $adminId): bool
    {
        return (bool)self::save($adminId, ['two_factor_time' => time()]);
    }

    /**
     * 重置绑定，清空密钥与绑定时间，下次登录重新绑定
     * @param array $adminIds 管理员ID集合
     * @return int 重置人数
     */
    public static function reset(array $adminIds): int
    {
        $count = 0;
        foreach ($adminIds as $adminId) {
            if (!empty(self::secret((int)$adminId)) || !empty(self::boundTime((int)$adminId))) {
                self::save((int)$adminId, ['two_factor_secret' => '', 'two_factor_time' => null]);
                $count++;
            }
        }

        return $count;
    }

    /**
     * 绑定时间
     * @param int $adminId 管理员ID
     * @return int
     */
    public static function boundTime(int $adminId): int
    {
        return (int)Admin::where('id', $adminId)->value('two_factor_time');
    }

    /**
     * 校验动态口令
     * @param string $secret 密钥
     * @param string $code   动态口令
     * @return bool
     */
    public static function verify(string $secret, string $code): bool
    {
        if (empty($secret) || !preg_match('/^\d{' . self::CODE_LENGTH . '}$/', trim($code))) {
            return false;
        }

        $auth = new GoogleAuthenticator();
        $auth->setCodeLength(self::CODE_LENGTH);

        return $auth->verifyCode($secret, trim($code), self::DISCREPANCY);
    }

    /**
     * 生成验证器扫码内容（otpauth 协议，二维码在浏览器本地渲染，密钥不外发）
     * @param string $label  验证器中显示的名称
     * @param string $secret 密钥
     * @return string
     */
    public static function otpAuthUrl(string $label, string $secret): string
    {
        $issuer = (string)config('site.name');

        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            rawurlencode($issuer),
            rawurlencode($label),
            $secret,
            rawurlencode($issuer),
            self::CODE_LENGTH,
            self::PERIOD
        );
    }

    /**
     * 密钥分组展示，便于手动录入
     * @param string $secret 密钥
     * @return string
     */
    public static function formatSecret(string $secret): string
    {
        return implode(' ', str_split($secret, 4));
    }

    /**
     * 更新管理员的验证字段
     * @param int   $adminId 管理员ID
     * @param array $data    更新数据
     * @return bool
     */
    private static function save(int $adminId, array $data): bool
    {
        $admin = Admin::find($adminId);
        if (empty($admin)) {
            return false;
        }

        foreach ($data as $field => $value) {
            $admin->$field = $value;
        }

        return (bool)$admin->save();
    }
}
