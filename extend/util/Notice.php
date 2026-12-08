<?php

namespace extend\util;

/**
 * 通知
 */
class Notice
{
    public static function sendTelegram(string $text, string $chatId, string $token): void
    {
        //$token = '9070053263:AAFWrvO6rqIB4qJgq6mAcQHPLZFguxJpBhQ';
        //$chatId = '-5520481337';
        $url = "https://api.telegram.org/bot{$token}/sendMessage";
        $ch = curl_init($url);
        $params = ['chat_id' => $chatId, 'text' => $text];
        $opts = [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ];
        if ($proxy = getenv('steam_proxy')) {
            $opts[CURLOPT_PROXY] = $proxy;
        }
        curl_setopt_array($ch, $opts);
        curl_exec($ch);
        curl_close($ch);
    }

    public static function sendTelegramCs(string $text): void
    {
        $token = '9216587841:AAHsMKQcms-bnoi_IpvM2_VAbEzhG3xAXHw';
        $chatId = '-1004311947374';
        Notice::sendTelegram($text, $chatId, $token);
    }

    public static function sendTelegramBox(string $text): void
    {
        $token = '9070053263:AAFWrvO6rqIB4qJgq6mAcQHPLZFguxJpBhQ';
        $chatId = '-5520481337';
        Notice::sendTelegram($text, $chatId, $token);
    }

}
