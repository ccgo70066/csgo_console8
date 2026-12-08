<?php

namespace app\common\service;

use think\facade\Db;

class BaseService
{
    /**
     * 发送系统消息
     * @param $user_id
     * @param $text
     * @return void
     */
    public static function sendSysMessage($user_id, $text, $text_json = '')
    {
        $data = [
            'user_id'     => $user_id,
            'is_all_user' => 0,
            'text'        => $text,
            'text_json'   => json_encode($text_json, JSON_UNESCAPED_UNICODE),
            'action'      => '',
            'show_time'   => datetime(),
        ];
        self::sendMessage($data);
    }

    /**
     * 基于多语言翻译键发送站内通知
     * 中英文文案均从 resource/translations/{zh,en,ru}/messages.php 读取
     * 写入规则参照 sendSysMessage：text 固定存中文，text_json 存 {"en":"...","ru":"..."}
     *
     * @param int    $user_id    接收用户 ID
     * @param string $key        翻译键（例：notice_battle_win）
     * @param array  $params     占位符替换参数（例：['amount' => 100]）
     * @param string $action     跳转类型，默认空串
     * @param mixed  $action_url 跳转目标 ID，默认空串
     * @return void
     */
    public static function sendSysMessageByI18n($user_id, string $key, array $params = [], string $action = '', $action_url = '')
    {
        $row = self::buildSysMessageI18n($user_id, $key, $params, $action, $action_url);
        $row['is_all_user'] = 0;
        $row['show_time']   = datetime();
        self::sendMessage($row);
    }

    /**
     * 基于多语言翻译键构造一条 sys_message_log 记录（不写入）
     * 适用于 BattleService::finalSettle / LuckGoodsService 等需批量 insertAll 的场景
     *
     * @param int    $user_id
     * @param string $key
     * @param array  $params
     * @param string $action
     * @param mixed  $action_url
     * @return array [user_id, text, text_json, action(, action_url)]
     */
    public static function buildSysMessageI18n($user_id, string $key, array $params = [], string $action = '', $action_url = ''): array
    {
        $row = [
            'user_id'   => $user_id,
            'text'      => __($key, $params, null, 'zh'),
            'text_json' => json_encode([
                'en' => __($key, $params, null, 'en'),
                'ru' => __($key, $params, null, 'ru'),
            ], JSON_UNESCAPED_UNICODE),
            'action'    => $action,
        ];
        if ($action_url !== '' && $action_url !== null) {
            $row['action_url'] = $action_url;
        }
        return $row;
    }

    public static function sendMessage($data)
    {
        Db::name('sys_message_log')->insert($data);
    }

    /**
     * 发送系统消息给所有人
     * @param $user_id
     * @param $text
     * @return void
     */
    public static function sendSysMessageAllUser($text)
    {
        Db::name('sys_message_log')->insert([
            'user_id'     => 0,
            'is_all_user' => 1,
            'text'        => $text,
            'action'      => '',
            'show_time'   => datetime(),
        ]);
    }


    /**
     * 发送系统通知（多语言文案统一取自 resource/translations/{zh,en,ru}/messages.php）
     * @param $user_id
     * @param string $key  英文文案（翻译键），含 %s 占位符
     * @param array  $vars 按顺序替换 %s 的参数
     * @return void
     */
    public static function sendNotice($user_id, string $key, array $vars = [])
    {
        [$text, $text_json] = notice_lang($key, $vars);
        self::sendSysMessage($user_id, $text, $text_json);
    }

}
