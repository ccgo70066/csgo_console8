<?php

return [
    // ==================== console 通用 - 上传与余额 ====================
    'Operation failed'                                                      => 'Operation fehlgeschlagen',
    'Insufficient balance'                                                  => 'Guthaben unzureichend',
    'No results were found'                                                 => 'Keine Ergebnisse gefunden',
    'Upload files cannot exceed 20M'                                        => 'Hochgeladene Dateien dürfen 20 MB nicht überschreiten',
    // ==================== console 通知消息日志（sys_message_log）文案 ====================
    'System gift, Ⓖ Coins amount: +%s (Reason: %s)'                         => 'Systemgeschenk, Münzen: +%s (Grund: %s)',
    'System penalty, Ⓖ Coins amount: -%s (Reason: %s)'                      => 'Systemstrafe, Münzen: −%s (Grund: %s)',
    'Your avatar has been approved!'                                        => 'Ihr Avatar wurde genehmigt!',
    'Your avatar is not compliant, please upload a new one!'                => 'Ihr Avatar ist nicht konform, bitte laden Sie einen neuen hoch!',
    'Deposit successful! Your %s Coins have been credited to your account!' => 'Aufladung erfolgreich! %s Münzen wurden deinem Konto gutgeschrieben.',
    'The Roll room you are in: %s has drawn the winner!'                    => 'Der Roll-Raum, in dem Sie sind: %s hat bereits den Gewinner ermittelt!',
    // ==================== 通用提示 ====================
    'success'                                                               => 'Erfolg',
    'operation_success'                                                     => 'Operation erfolgreich',
    'operation_failed'                                                      => 'Operation fehlgeschlagen',
    'illegal_request'                                                       => 'Ungültige Anfrage',
    'illegal_access'                                                        => 'Unzulässiger Zugriff',
    'no_response'                                                           => 'Keine Antwort',
    'param_error'                                                           => 'Parameterfehler',
    'invalid_param'                                                         => 'Ungültiger Parameter',
    'please_try_again'                                                      => 'Bitte erneut versuchen',
    'request_failed_try_later'                                              => 'Anfrage fehlgeschlagen, bitte später erneut versuchen',
    'frequent_operation_try_later'                                          => 'Zu häufige Aktionen, bitte später erneut versuchen!',
    'server_busy_try_later'                                                 => 'Der Server ist vorübergehend beschäftigt, bitte später erneut versuchen',
    'please_login'                                                          => 'Bitte anmelden',
    'upload_failed'                                                         => 'Hochladen fehlgeschlagen',
    'get_failed'                                                            => 'Abrufen fehlgeschlagen',
    'get_success'                                                           => 'Erfolgreich abgerufen',
    'get_data_success'                                                      => 'Daten erfolgreich abgerufen',
    'data_not_exist'                                                        => 'Daten existieren nicht',
    // ==================== 登录注册 / 账号 ====================
    'login_success'                                                         => 'Anmeldung erfolgreich',
    'register_success'                                                      => 'Registrierung erfolgreich',
    'logout_success'                                                        => 'Abmeldung erfolgreich',
    'get_captcha'                                                           => 'Bestätigungscode anfordern',
    'captcha_error'                                                         => 'Bestätigungscode falsch',
    'graphic_captcha_error'                                                 => 'Grafik-Bestätigungscode falsch',
    'user_not_exist'                                                        => 'Benutzer existiert nicht',
    'set_password_success'                                                  => 'Passwort erfolgreich festgelegt',
    'reset_password_success'                                                => 'Passwort erfolgreich zurückgesetzt',
    'password_error'                                                        => 'Passwort falsch',
    // 已有英文键调用（保持兼容）
    'email_not_register'                                                    => 'E-Mail nicht registriert',
    'error_type'                                                            => 'Typfehler',
    // ==================== 邮箱 / 短信验证码 ====================
    'use_valid_email'                                                       => 'Bitte gültige E-Mail verwenden',
    'not_registered_please_register'                                        => 'Sie sind noch nicht registriert, bitte zuerst registrieren',
    'operation_failed_use_other_login'                                      => 'Operation fehlgeschlagen, bitte andere Anmeldemethode verwenden',
    'captcha_sent_success'                                                  => 'Bestätigungscode erfolgreich gesendet!',
    'phone_number_incorrect'                                                => 'Telefonnummer ungültig',
    'send_frequently'                                                       => 'Senden zu häufig',
    'send_success'                                                          => 'Erfolgreich gesendet',
    'send_failed_try_later'                                                 => 'Senden fehlgeschlagen, bitte später erneut versuchen',
    // ==================== 对战 ====================
    'box_data_format_incorrect'                                             => 'Ungültiges Format der Kassendaten',
    'battle_create_failed_contact_service'                                  => 'Kampf konnte nicht erstellt werden, bitte Support kontaktieren',
    'max_eight_battles'                                                     => 'Sie können maximal acht Kämpfe gleichzeitig erstellen oder beitreten, bitte später erneut versuchen',
    'create_failed_try_later'                                               => 'Erstellung fehlgeschlagen, bitte später erneut versuchen!',
    'selected_box_cannot_battle'                                            => 'Die gewählte Kiste kann nicht für Kämpfe verwendet werden',
    's_coin_insufficient'                                                   => 'Guthaben unzureichend, Erstellung fehlgeschlagen',
    'create_room_success'                                                   => 'Raum erfolgreich erstellt',
    'create_room_failed'                                                    => 'Raumerstellung fehlgeschlagen',
    'copy_room_success'                                                     => 'Raumlink kopiert',
    'copy_room_failed'                                                      => 'Raumlink konnte nicht kopiert werden',
    'battle_create_failed_try_later'                                        => 'Kampf konnte nicht erstellt werden, bitte später erneut versuchen',
    'room_too_hot_try_later'                                                => 'Der Raum ist sehr beliebt, bitte später erneut versuchen',
    'join_battle_success'                                                   => 'Kampf erfolgreich beigetreten',
    'join_battle_failed_try_later'                                          => 'Kampf konnte nicht beigetreten werden, bitte später erneut versuchen!',
    'cancel_success'                                                        => 'Erfolgreich abgebrochen',
    'exit_success'                                                          => 'Erfolgreich verlassen',
    'update_status_failed'                                                  => 'Statusaktualisierung fehlgeschlagen',
    'create_battle_failed'                                                  => 'Kampf konnte nicht erstellt werden',
    'already_joined_battle'                                                 => 'Sie nehmen bereits an diesem Kampf teil',
    'battle_starting'                                                       => 'Der Kampf beginnt',
    'battle_ended'                                                          => 'Der Kampf ist beendet',
    'join_battle_failed'                                                    => 'Kampfbeteiligung fehlgeschlagen',
    'participants_full'                                                     => 'Teilnehmerzahl erreicht',
    'battle_not_exist'                                                      => 'Kampf existiert nicht',
    'battle_started_cannot_cancel'                                          => 'Der Kampf hat bereits begonnen, kann nicht abgebrochen werden',
    'cancel_failed'                                                         => 'Abbruch fehlgeschlagen',
    'not_joined_battle'                                                     => 'Sie nehmen an diesem Kampf nicht teil',
    'exit_failed_refresh'                                                   => 'Verlassen fehlgeschlagen, bitte Seite aktualisieren',
    // ==================== 箱子 / 开箱 ====================
    'The box has already been opened'                                       => 'Du hast diese Kiste heute schon geöffnet. Komm morgen wieder.',
    'Level insufficient, cannot open'                                       => 'Deine Stufe ist zu niedrig, um diese Kiste zu öffnen',
    'box_expired'                                                           => 'Diese Kiste ist abgelaufen',
    'box_open_success'                                                      => 'Kiste erfolgreich geöffnet',
    'price_cannot_be_empty'                                                 => 'Der Preis darf nicht leer sein',
    'exceed_box_open_times'                                                 => 'Öffnungslimit überschritten',
    'box_open_failed_try_later'                                             => 'Kiste konnte nicht geöffnet werden, bitte später erneut versuchen',
    'box_removed_choose_other'                                              => 'Diese Kiste wurde entfernt. Bitte wähle eine andere',
    'box_open_limit_rest'                                                   => 'Öffnungslimit erreicht, bitte mach eine Pause',
    'box_sold_out'                                                          => 'Diese Kiste ist ausverkauft',

    // ==================== 箱子规则提示 ====================
    'box_tip_steam_login'                                                   => 'Melde dich über Steam an',
    'box_tip_once_per_account'                                              => 'Nur 1 Chance pro Konto',
    'box_tip_later_cost_coins'                                              => 'Weitere Öffnungen kosten Münzen',
    'box_tip_free_opened'                                                   => 'Kostenlose Öffnungen genutzt: %s',
    'box_tip_deposit_days_unlock'                                           => 'An 3 beliebigen Tagen innerhalb von 7 Tagen einzahlen zur Freischaltung (%s/3 erledigt)',
    'box_tip_deposit_weekly_reset'                                          => 'Reset jeden Montag um 00:00 — 1 Chance pro Woche',
    'box_tip_vip_upgrade'                                                   => 'Du bist VIP {:vip} — zahle {:amount} ein, um VIP {:level} zu erreichen',
    'box_tip_vip_reached'                                                   => 'Du bist VIP %s — kostenlose Öffnung freigeschaltet',
    'box_tip_once_per_level'                                                => 'Nur 1 Chance pro Stufe',
    'box_tip_daily_deposit_unlock'                                          => 'Zahle heute {:amount} ein zur Freischaltung — noch {:diff}',
    'box_tip_daily_reached'                                                 => 'Heutige Einzahlung von {:amount} erreicht — kostenlose Öffnung verfügbar',
    'box_tip_daily_once'                                                    => '1 Chance pro Tag, Reset um 00:00, verfällt',
    'box_tip_time_deposit_diff'                                             => 'Zum Freischalten insgesamt {:amount} einzahlen — Sie müssen noch {:diff} einzahlen',
    'box_tip_time_days'                                                     => 'Verfügbar {:days} Tage nach Registrierung — Countdown: {:time}',
    // ==================== 幸运饰品 ====================
    'balance_insufficient'                                                  => 'Guthaben unzureichend',
    'commission_insufficient'                                               => 'Provisionsguthaben unzureichend',
    // ==================== 支付 / 充值 / 卡密 ====================
    'discount_code_invalid'                                                 => 'Gutscheincode ungültig',
    'discount_code_available'                                               => 'Gutscheincode gültig',
    'exchange_success'                                                      => 'Erfolgreich eingelöst',
    'exchange_failed'                                                       => 'Einlösung fehlgeschlagen',
    // ==================== ROLL 房 ====================
    'room_not_exist'                                                        => 'Raum nicht gefunden',
    'roll_not_started'                                                      => 'Die Rolls-Runde hat noch nicht begonnen',
    'join_roll_room_success'                                                => 'Du bist dem Rolls-Raum beigetreten!',
    'already_joined_room'                                                   => 'Sie sind diesem Raum bereits beigetreten',
    'join_failed_exchange_amount'                                           => 'Teilnahme fehlgeschlagen, bitte erneut {:amount} einlösen zur Teilnahme',
    'join_failed_time_exchange_amount'                                      => 'Teilnahme fehlgeschlagen, bitte in Zeitraum {:start}-{:end} erneut {:amount} einlösen zur Teilnahme',
    'not_meet_participation'                                                => 'Teilnahmedingungen nicht erfüllt',
    'room_full'                                                             => 'Der Raum ist voll.',
    'code_input_error_reenter'                                              => 'Passwortfehler, bitte erneut eingeben',
    'room_ended'                                                            => 'Die Rolls-Runde ist beendet',
    'room_not_started'                                                      => 'Die Rolls-Runde hat noch nicht begonnen',
    'room_disabled'                                                         => 'Die Rolls-Runde ist deaktiviert',
    'only_anchor_invite_users'                                              => 'Nur vom Streamer eingeladene Benutzer können teilnehmen',
    'join_roll_failed_try_later'                                            => 'Roll beitreten fehlgeschlagen, bitte später erneut versuchen',
    // ==================== 任务 ====================
    'cannot_claim_reward_yet'                                               => 'Belohnung kann noch nicht abgeholt werden~',
    // ==================== 用户信息 / 背包 / 提取 ====================
    'decompose_success'                                                     => 'Erfolgreich zerlegt',
    'decompose_failed'                                                      => 'Zerlegen fehlgeschlagen',
    'wrong_operation'                                                       => 'Falsche Operation',
    'please_enter_valid_id'                                                 => 'Bitte gültige Ausweisnummer eingeben',
    'please_upload_photo'                                                   => 'Bitte ein Foto hochladen',
    'add_success_wait_review'                                               => 'Erfolgreich hinzugefügt, bitte Überprüfung abwarten',
    'some_items_not_withdrawable'                                           => 'Einige Items können nicht abgeholt werden',
    'withdraw_failed_bind_steam'                                            => 'Abholen fehlgeschlagen – bitte zuerst deine Trade-URL hinterlegen!',
    'withdraw_failed_try_later'                                             => 'Abholen fehlgeschlagen, bitte später erneut versuchen',
    'withdraw_recovery_permission_disabled'                                 => 'Dein Konto hat keine Abholberechtigung',
    'apply_withdraw_success'                                                => 'Items versendet! Prüfe das Steam-Tauschangebot und nimm es rechtzeitig an.',
    'withdraw_failed'                                                       => 'Abholen fehlgeschlagen',
    'some_items_not_withdrawing'                                            => 'Einige Items können nicht abgeholt werden',
    'withdrawing_cannot_cancel'                                             => 'Abholung läuft, kann nicht abgebrochen werden',
    'info_exception_retry'                                                  => 'Information fehlerhaft, bitte erneut versuchen',
    'contains_withdrawing_items'                                            => 'Auswahl enthält Items, die gerade abgeholt werden – bitte neu auswählen',
    'contains_withdrawn_items'                                              => 'Auswahl enthält bereits abgeholte Items – bitte neu auswählen',
    'retrieve_need_min_recharge'                                            => 'Zum Abholen von Items ist eine Aufladung von mindestens 10 $ nötig.',
    'retrieve_gift_partial_success'                                         => 'Geschenk-Skins abgeholt. Lade 10 $ auf, um die übrigen Items freizuschalten.',
    'steam_inventory_private'                                               => 'Dein Steam-Inventar ist privat — bitte auf Öffentlich stellen',
    'trade_link_invalid'                                                    => 'Ungültiger Trade-Link, bitte aktualisieren',
    'bind_steam_link_first'                                                 => 'Bitte verknüpfe zuerst deinen Steam-Link',
    // ==================== 礼品卡 ====================
    'please_fill_gift_number'                                               => 'Bitte Geschenk-Nummer eingeben',
    'gift_card_in_use_retry'                                                => 'Diese Geschenkkarte wird verwendet, bitte später erneut versuchen',
    'please_enter_correct_gift_card'                                        => 'Bitte korrekte Geschenkkarten-Nummer eingeben',
    'gift_card_fully_claimed'                                               => 'Die Guthaben der Geschenkkarte sind aufgebraucht',
    'gift_card_used'                                                        => 'Geschenkkarte wurde bereits verwendet',
    'gift_card_expired'                                                     => 'Geschenkkarte ist abgelaufen',
    'gift_card_not_started'                                                 => 'Die Geschenkkarte ist noch nicht aktiv',
    'not_anchor_subordinate_gift'                                           => 'Du wurdest nicht vom Streamer eingeladen und kannst dieses Geschenk nicht abholen',
    'need_exchange_amount'                                                  => '{:amount} Einlösung erforderlich',
    // ==================== 货币 / 签到 ====================
    'currency_param_error'                                                  => 'Währungsparameterfehler',
    'switch_success'                                                        => 'Erfolgreich gewechselt',
    'already_signed_today'                                                  => 'Bereits heute eingecheckt',
    // ==================== 用户资料 / 邀请码 / 实名 ====================
    'exists_cannot_modify'                                                  => 'Existiert bereits, Änderung nicht erlaubt',
    'bind_failed_steam_bound'                                               => 'Verknüpfung fehlgeschlagen, dieser Steam-Link ist bereits verknüpft; bei Fragen bitte Support kontaktieren',
    'invite_code_modify_limit'                                              => 'Änderungslimit des Einladungscodes erreicht',
    'invite_code_taken'                                                     => 'Einladungscode bereits belegt',
    'parent_invite_code_not_exist'                                          => 'Der Einladungscode des Einladers existiert nicht',
    'parent_already_bound'                                                  => 'Du hast bereits einen Einlader verknüpft, eine erneute Verknüpfung ist nicht möglich',
    'cannot_mutual_inviter'                                                 => 'Gegenseitiges Setzen als Einlader nicht erlaubt',
    'cannot_use_own_invite_code'                                            => 'Eigener Einladungscode nicht erlaubt',
    'nickname_taken'                                                        => 'Dieser Benutzername ist bereits vergeben',
    'auth_failed_minor_prohibited'                                          => 'Verifizierung fehlgeschlagen; Minderjährigen ist die Nutzung dieser Website untersagt, bitte Nutzungsbedingungen beachten',
    // ==================== 其它服务 ====================
    'modify_data_failed'                                                    => 'Datenänderung fehlgeschlagen',
    // ==================== 登录 / 注册扩展 ====================
    'please_enter_valid_account'                                            => 'Bitte korrektes Konto eingeben',
    'account_already_exists'                                                => 'Konto existiert bereits',
    'account_or_password_error'                                             => 'Benutzername oder Passwort falsch',
    'captcha_invalid'                                                       => 'Bestätigungscode ungültig',
    'user_abnormal_contact_service'                                         => 'Dein Konto ist eingeschränkt. Bitte kontaktiere den Support!',
    'third_platform_unsupported'                                            => 'Drittanbieter-Login-Plattform derzeit nicht unterstützt',
    'steam_login_verify_failed'                                             => 'Steam-Login-Überprüfung fehlgeschlagen, bitte erneut anmelden',
    'steam_login_replay'                                                    => 'Steam-Login ist abgelaufen, bitte erneut anmelden',
    // ==================== 上传 / 文件 ====================
    'file_info_error'                                                       => 'Dateiinformationsfehler',
    'check_server_permission'                                               => 'Bitte Lese-/Schreibrechte des Servers prüfen!',
    'chunk_upload_success'                                                  => 'Dateiteil erfolgreich hochgeladen',
    'file_name_error'                                                       => 'Dateinamefehler',
    'file_rw_error'                                                         => 'Datei-Lese-/Schreibfehler',
    'file_exception_reupload'                                               => 'Datei fehlerhaft, bitte erneut hochladen',
    'upload_success'                                                        => 'Hochladen erfolgreich',
    'download_url_required'                                                 => 'Download-Adresse darf nicht leer sein!',
    'write_file_failed'                                                     => 'Dateischreiben fehlgeschlagen',
    'file_max_size'                                                         => 'Datei maximal {:size}',
    'forbidden_file_type'                                                   => 'Für Upload verbotener Dateityp',
    // ==================== 邮件 ====================
    'email_subject_captcha'                                                 => 'Bestätigungscode',
    'captcha_expired_now'                                                   => 'Der aktuelle Bestätigungscode ist abgelaufen!',
    'all_emails_exceeded_limit'                                             => 'Für diese E-Mail-Adresse wurde das Versandlimit von {:times} erreicht',
    'missing_required_info'                                                 => 'Erforderliche Informationen fehlen',
    'test_email_subject'                                                    => 'Test-E-Mail',
    'test_email_body'                                                       => 'Wenn Sie diese E-Mail sehen, war der Test erfolgreich!',
    // ==================== 操作频率 ====================
    'no_repeat_submit'                                                      => 'Mehrfaches Absenden nicht erlaubt',
    // ==================== 站内通知消息 (sys_message_log) ====================
    // 说明: 写入 aa_sys_message_log 表的所有站内通知文案统一在此维护
    // - text 列存放中文文案, 由 __($key, $params, null, 'zh') 生成
    // - text_json 列存放其他语言, 由 __($key, $params, null, 'en'/'ru') 生成
    // - 有占位符的通过 {:xxx} 替换, 例: notice_recharge_success 使用 {:amount}
    // 对战结果通知 (action=battle, action_url=对战ID)
    'notice_battle_win'                                                     => 'Dein Kampf wurde gewonnen. Tippe für Details.',
    'notice_battle_lose'                                                    => 'Dein Kampf wurde knapp verloren. Tippe für Details.',
    // 对战超时无人参与自动取消退款通知
    'notice_battle_expire_cancel'                                           => 'Ihr Kampf wurde mangels Teilnehmern abgebrochen',
    // 充值到账通知
    'notice_recharge_success'                                               => 'Aufladung erfolgreich! {:amount} Münzen wurden deinem Konto gutgeschrieben.',
    // ==================== 短信网关状态 ====================
    'sms_status_success'                                                    => 'SMS erfolgreich gesendet',
    'sms_status_param_missing'                                              => 'Parameter unvollständig',
    'sms_status_server_unsupported'                                         => 'Der Server-Support fehlt, bitte curl- oder fsocket-Support prüfen, Hosting-Anbieter kontaktieren oder wechseln!',
    'sms_status_password_error'                                             => 'Passwort falsch',
    'sms_status_account_not_exist'                                          => 'Konto existiert nicht',
    'sms_status_balance_insufficient'                                       => 'Guthaben unzureichend',
    'sms_status_account_expired'                                            => 'Konto ist abgelaufen',
    'sms_status_ip_restricted'                                              => 'IP-Adressbeschränkung',
    'sms_status_sensitive_content'                                          => 'Inhalt enthält sensible Wörter',
    // ==================== 取回订单状态 ====================
    'recovery_status_pending_review'                                        => 'Überprüfung ausstehend',
    'recovery_status_pending_shipment'                                      => 'Versand ausstehend',
    'recovery_status_shipping'                                              => 'Wird versandt',
    'recovery_status_completed'                                             => 'Bestellung abgeschlossen',
    'recovery_status_cancelled'                                             => 'Bestellung storniert',
    'recovery_status_unknown'                                               => 'Statusanomalie, bitte Support kontaktieren',
    // ==================== 内部异常消息 ====================
    'request_failed_with_code'                                              => 'Anfrage fehlgeschlagen, Code: {:code}',
    // ==================== 合约 ====================
    'contract_closed'                                                       => 'Vertrag ist vorübergehend nicht verfügbar',
    'contract_item_count_error'                                             => 'Bitte wählen Sie 3 bis 10 Gegenstände',
    'contract_item_price_error'                                             => 'Der Artikelpreis muss zwischen 0,3 und 1000 liegen',
    'contract_bag_item_invalid'                                             => 'Die ausgewählten Gegenstände sind nicht verfügbar',
    'contract_tier_not_exist'                                               => 'Stufe existiert nicht',
    'contract_target_not_exist'                                             => 'Zielgegenstand existiert nicht',
    'contract_target_amount_out_range'                                      => 'Zielbetrag außerhalb des zulässigen Bereichs',
    'contract_goods_not_exist'                                              => 'Kein Gegenstand verfügbar, bitte später erneut versuchen',
    'upgrade_hit_rate_out_range'                                            => 'Angezeigte Wahrscheinlichkeit außerhalb des erlaubten Bereichs (1%-80%)',
    'upgrade_cash_amount_error'                                             => 'Ungültiger Einsatzbetrag',
    'upgrade_invest_empty'                                                  => 'Bitte Gegenstände oder Betrag einsetzen',
    'upgrade_multiple_error'                                                => 'Ungültiger Multiplikator',
    'upgrade_bag_item_invalid'                                              => 'Der gewählte Gegenstand ist nicht in deinem Inventar verfügbar',
    'upgrade_target_empty'                                                  => 'Bitte Zielgegenstand auswählen',
    'upgrade_target_not_exist'                                              => 'Zielgegenstand existiert nicht',
    'upgrade_item_exceed'                                                   => 'Maximal {:num} Gegenstände möglich',
    'upgrade_log_note'                                                      => 'Upgrade',

    // ==================== 接口错误码(与 app\common\library\Error 常量一致) ====================
    // JK_DONE
    '1'                                                                     => 'Anfrage erfolgreich',
    // JK_ERROR
    '0'                                                                     => 'Anfrage fehlgeschlagen, bitte später erneut versuchen',
    // JK_FORM_ERR
    '422'                                                                   => 'Anfragedaten fehlerhaft',
    // JK_DATA_DUPLICATE
    '11000'                                                                 => 'Ausnahme: doppelte Daten',
    // JK_FAIL
    '12000'                                                                 => 'Anfrage fehlgeschlagen, bitte später erneut versuchen',
    // JK_DATA_ALREADY_EXIST
    '13000'                                                                 => 'Daten existieren bereits',
    // JK_DATA_NOT_EXIST
    '13001'                                                                 => 'Daten existieren nicht',
    // JK_DATA_IS_DELETED
    '13002'                                                                 => 'Daten gelöscht',
    // JK_DATA_IS_DISABLE
    '13003'                                                                 => 'Daten deaktiviert',
    // JK_DATA_STATUS_FORBID
    '13004'                                                                 => 'Datenstatus nicht zulässig',
    // JK_DATA_CREATE_FAIL
    '13005'                                                                 => 'Datenerstellung fehlgeschlagen',
    // JK_DATA_DELETE_FAIL
    '13006'                                                                 => 'Datenlöschen fehlgeschlagen',
    // JK_DATA_UPDATE_FAIL
    '13007'                                                                 => 'Datenaktualisierung fehlgeschlagen',
    // JK_DATA_SELECT_FAIL
    '13013'                                                                 => 'Datenabfrage fehlgeschlagen',
    // JK_VALID_NO_UPDATE
    '13008'                                                                 => 'Keine Inhaltsänderung',
    // JK_VALID_FAIL
    '13009'                                                                 => 'Inhaltsüberprüfung fehlgeschlagen',
    // JK_TOKEN_LOCK_FAIL
    '13010'                                                                 => 'Token-Überprüfung fehlgeschlagen',
    // JK_MONGO_FAIL
    '13011'                                                                 => 'Datenbank-Ausnahme',
    // JK_REDIS_FAIL
    '13012'                                                                 => 'Cache-Datenbank-Ausnahme',
    // JK_ACTION_UNAUTHORIZED
    '80100401'                                                              => 'Token nicht autorisiert',
    // JK_ACTION_NOT_ALLOW
    '80100403'                                                              => 'Keine Betriebsberechtigung',
    // JK_VALIDATION_FAILED
    '80100422'                                                              => 'Parametervalidierung fehlgeschlagen',
    // JK_SYSTEM_MAINTENANCE
    '80100999'                                                              => 'Website in Wartung',
    // JK_ADMIN_TOKEN_HAS_UPDATED
    '80100810'                                                              => 'Token aktualisiert',
    // JK_CREATE_USER_FAIL
    '80101000'                                                              => 'Kontoerstellung fehlgeschlagen',
    // JK_USER_NOT_EXIST
    '80101011'                                                              => 'Konto existiert nicht',
    // JK_USER_PASSWD_ERROR
    '80101013'                                                              => 'Konto oder Passwort falsch',
    // JK_MOBILE_PHONE_NOT_EXIST
    '80101020'                                                              => 'Diese Telefonnummer existiert nicht',
    // JK_MOBILE_PHONE_ALREADY_USED
    '80101021'                                                              => 'Diese Telefonnummer wird bereits verwendet',
    // JK_EMAIL_ALREADY_USED
    '80101022'                                                              => 'Diese E-Mail wird bereits verwendet',
    // JK_INVITE_CODE_ERROR
    '80101023'                                                              => 'Einladungscode falsch',
    // JK_INVITE_CODE_USE_COUNT_LIMIT
    '80101024'                                                              => 'Einladungscode-Verwendungslimit überschritten',
    // JK_INVITE_CODE_REQUIRE
    '80101025'                                                              => 'Einladungscode erforderlich',
    // JK_EMAIL_DISABLE_USE
    '80101026'                                                              => 'Diese E-Mail derzeit nicht nutzbar',
    // JK_MOBILE_PHONE_DISABLE
    '80101027'                                                              => 'Diese Telefonnummer derzeit nicht nutzbar',
    // JK_NICKNAME_ALREADY_USED
    '80101031'                                                              => 'Dieser Benutzername ist bereits vergeben',
    // JK_MOBILE_PHONE_NOT_REGISTER
    '80101032'                                                              => 'Diese Telefonnummer nicht registriert',
    // JK_VALID_CODE_WRONG
    '80105000'                                                              => 'Bestätigungscode falsch',
    // JK_VALID_CODE_ALREADY_EXPIRED
    '80105001'                                                              => 'Der aktuelle Bestätigungscode ist ungültig',
    // JK_VALID_CODE_NOT_EXPIRED
    '80105002'                                                              => 'Der letzte Bestätigungscode ist noch gültig',
    // JK_VALID_CODE_IS_SENDED
    '80105003'                                                              => 'Der letzte Bestätigungscode wurde bereits gesendet',
    // JK_NOT_EXITS_MOBILE_PHONE
    '80105004'                                                              => 'Keine Telefonnummer verknüpft',
    // JK_SMS_SEND_FAIL
    '80105021'                                                              => 'SMS-Code-Senden fehlgeschlagen',
    // JK_OPEN_API_RULE_ERROR
    '80105400'                                                              => 'Schnittstellenregeln-Konfigurationsfehler',
    // JK_OPEN_API_FORBID
    '80105401'                                                              => 'Schnittstellenzugriff verboten',
    // JK_OPEN_API_PARAM_ERROR
    '80105402'                                                              => 'Schnittstellenparameterfehler',
    // JK_NOT_ADULT
    '80106000'                                                              => 'Spielen für Minderjährige verboten',
    // JK_IDCARD_NO_MATCH
    '80106001'                                                              => 'Name stimmt nicht mit dem Ausweis überein',
    // JK_IDCARD_Format
    '80106002'                                                              => 'Ausweisformat ungültig',
    // JK_IDCARD_NO_UPDATE
    '80106003'                                                              => 'Ausweis existiert bereits, Änderung nicht erlaubt',
    // JK_REALNAME_NO_NULL
    '80106004'                                                              => 'Realer Name darf nicht leer sein',
    // JK_ERR_BIRTHDAY_FORMAT
    '80106005'                                                              => 'Geburtsdatumsformat ungültig',
    // JK_CAPTCHA_CODE_ERROR
    '80105005'                                                              => 'Grafikcode falsch',
    // JK_NICKNAME_NOT_SAFE
    '80106008'                                                              => 'Enthält Sonderzeichen, bitte erneut eingeben',
    // JK_USER_ODD
    '80106009'                                                              => 'Konto anormal, bitte Support kontaktieren',
    // JK_IDCARD_LIMIT
    '80106010'                                                              => 'Ausweis-Verknüpfungslimit überschritten',
    // JK_REG_LIMIT
    '80106016'                                                              => 'Registrierung fehlgeschlagen, bitte Support kontaktieren',
    // JK_MOBILE_PHONE_IS_DESTROY
    '80106017'                                                              => 'Diese Telefonnummer wurde deaktiviert',
    // JK_EMAIL_IS_DESTROY
    '80106018'                                                              => 'Diese E-Mail wurde deaktiviert',
    // JK_RATELIMITER
    '429'                                                                   => 'Anfragen zu häufig, bitte später erneut versuchen',
    // JK_ID_CARD_VALID_LIMIT
    '80106019'                                                              => 'Limit für reale Identitätsverifizierung erreicht',
    // JK_AIRMART_USER_EXIST
    '80106020'                                                              => 'Dieses Konto ist bereits verknüpft, erneute Verknüpfung nicht möglich',
    // JK_USER_DESTROY
    '80106021'                                                              => 'Konto wurde deaktiviert',
    // JK_LOGIN_EXPIRE
    '80106022'                                                              => 'Anmeldestatus ist abgelaufen',
    // JK_USER_PERMISSION_NOT_ALLOWED
    '80106026'                                                              => 'Systemupgrade läuft, bitte später erneut versuchen',
    // JK_USER_SAFE_PASSWD_ERROR
    '80106028'                                                              => 'Ursprüngliches Passwort falsch',
    // JK_PASS_NOT_SAME
    '80106033'                                                              => 'Beide Passwörter müssen übereinstimmen',
    // JK_ACCOUNT_IS_DESTROY
    '80106034'                                                              => 'Dieses Konto wurde deaktiviert',
    // JK_ACCOUNT_ALREADY_USED
    '80106035'                                                              => 'Dieses Konto wird bereits verwendet',
    // JK_VALID_NO_SHOW
    '13112'                                                                 => 'Kein Inhalt anzeigbar',
    // JK_STEAM_URL
    '80106036'                                                              => 'Steam-URL existiert bereits, Änderung nicht erlaubt',
    // JK_STEAM_URL_STATUS
    '80106040'                                                              => 'Steam-URL-Konto anormal',
    // JK_STEAM_URL_STATUS_NO_EXITS
    '80106041'                                                              => 'Steam-Trade-Konto existiert nicht',
    // JK_USER_TYPE
    '80106042'                                                              => 'Benutzertyp ungültig',
    // JK_BAD_REQUEST
    '80106044'                                                              => 'Ungültige Anfrage',
];
