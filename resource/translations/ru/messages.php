<?php

return [
    // ==================== console 通用 - 上传与余额 ====================
    'Operation failed'                                                      => 'Ошибка операции',
    'Insufficient balance'                                                  => 'Недостаточно средств',
    'No results were found'                                                 => 'Результаты не найдены',
    'Upload files cannot exceed 20M'                                        => 'Размер файла не может превышать 20 МБ',

    // ==================== console 通知消息日志（sys_message_log）文案 ====================
    'System gift, Ⓖ Coins amount: +%s (Reason: %s)'                         => 'Системный подарок, монеты: +%s (Причина: %s)',
    'System penalty, Ⓖ Coins amount: -%s (Reason: %s)'                      => 'Системное наказание, монеты: −%s (Причина: %s)',
    'Your avatar has been approved!'                                        => 'Ваш аватар одобрен!',
    'Your avatar is not compliant, please upload a new one!'                => 'Ваш аватар не соответствует требованиям, загрузите новый!',
    'Deposit successful! Your %s Coins have been credited to your account!' => 'Пополнение прошло успешно! На ваш счёт зачислено %s монет.',
    'The Roll room you are in: %s has drawn the winner!'                    => 'Ваш Rolls-раунд %s завершён — победитель определён!',

    // ==================== 通用提示 ====================
    'success'                                                               => 'Успешно',
    'operation_success'                                                     => 'Операция выполнена',
    'operation_failed'                                                      => 'Операция не удалась',
    'illegal_request'                                                       => 'Недопустимый запрос',
    'illegal_access'                                                        => 'Доступ запрещён',
    'no_response'                                                           => 'Нет ответа',
    'param_error'                                                           => 'Ошибка параметра',
    'invalid_param'                                                         => 'Неверный параметр',
    'please_try_again'                                                      => 'Пожалуйста, попробуйте ещё раз',
    'request_failed_try_later'                                              => 'Запрос не удался, повторите позже',
    'frequent_operation_try_later'                                          => 'Слишком много запросов, повторите позже',
    'server_busy_try_later'                                                 => 'Сервер перегружен, повторите позже',
    'please_login'                                                          => 'Пожалуйста, войдите в аккаунт',
    'upload_failed'                                                         => 'Загрузка не удалась',
    'get_failed'                                                            => 'Не удалось получить данные',
    'get_success'                                                           => 'Данные получены',
    'get_data_success'                                                      => 'Данные получены успешно',
    'data_not_exist'                                                        => 'Данные не существуют',

    // ==================== 登录注册 / 账号 ====================
    'login_success'                                                         => 'Вход выполнен успешно',
    'register_success'                                                      => 'Регистрация завершена',
    'logout_success'                                                        => 'Выход выполнен',
    'get_captcha'                                                           => 'Получить код подтверждения',
    'captcha_error'                                                         => 'Ошибка кода подтверждения',
    'graphic_captcha_error'                                                 => 'Неверный код с картинки',
    'user_not_exist'                                                        => 'Пользователь не найден',
    'set_password_success'                                                  => 'Пароль установлен',
    'reset_password_success'                                                => 'Пароль сброшен',
    'password_error'                                                        => 'Неверный пароль',
    // 已有英文键调用（保持兼容）
    'email_not_register'                                                    => 'Эл. почта не зарегистрирована',
    'error_type'                                                            => 'Ошибка типа',

    // ==================== 邮箱 / 短信验证码 ====================
    'use_valid_email'                                                       => 'Укажите корректный адрес эл. почты',
    'not_registered_please_register'                                        => 'Вы не зарегистрированы, пожалуйста, зарегистрируйтесь',
    'operation_failed_use_other_login'                                      => 'Операция не удалась, используйте другой способ входа',
    'captcha_sent_success'                                                  => 'Код подтверждения отправлен!',
    'phone_number_incorrect'                                                => 'Неверный номер телефона',
    'send_frequently'                                                       => 'Слишком частая отправка',
    'send_success'                                                          => 'Отправлено успешно',
    'send_failed_try_later'                                                 => 'Не удалось отправить, повторите позже',

    // ==================== 对战 ====================
    'box_data_format_incorrect'                                             => 'Неверный формат данных ящика',
    'battle_create_failed_contact_service'                                  => 'Не удалось создать битву, обратитесь в поддержку',
    'max_eight_battles'                                                     => 'Одновременно можно создать или участвовать не более восьми битв, повторите позже',
    'create_failed_try_later'                                               => 'Создание не удалось, повторите позже!',
    'selected_box_cannot_battle'                                            => 'Выбранный кейс не подходит для битвы',
    's_coin_insufficient'                                                   => 'Недостаточно средств. Пополните баланс.',
    'create_room_success'                                                   => 'Комната создана',
    'create_room_failed'                                                    => 'Не удалось создать комнату',
    'copy_room_success'                                                     => 'Комната скопирована',
    'copy_room_failed'                                                      => 'Не удалось скопировать комнату',
    'battle_create_failed_try_later'                                        => 'Не удалось создать битву, повторите позже',
    'room_too_hot_try_later'                                                => 'Комната перегружена, повторите позже',
    'join_battle_success'                                                   => 'Вы присоединились к битве',
    'join_battle_failed_try_later'                                          => 'Не удалось присоединиться к битве, повторите позже!',
    'cancel_success'                                                        => 'Отменено успешно',
    'exit_success'                                                          => 'Выход выполнен',
    'update_status_failed'                                                  => 'Не удалось обновить статус',
    'create_battle_failed'                                                  => 'Не удалось создать битву',
    'already_joined_battle'                                                 => 'Вы уже участвуете в этой битве',
    'battle_starting'                                                       => 'Битва начинается',
    'battle_ended'                                                          => 'Битва завершена',
    'join_battle_failed'                                                    => 'Не удалось присоединиться к битве',
    'participants_full'                                                     => 'Места для участников закончились',
    'battle_not_exist'                                                      => 'Битва не найдена',
    'battle_started_cannot_cancel'                                          => 'Битва уже началась, отменить нельзя',
    'cancel_failed'                                                         => 'Отмена не удалась',
    'not_joined_battle'                                                     => 'Вы не участвуете в этой битве',
    'exit_failed_refresh'                                                   => 'Выход не удался, обновите страницу',

    // ==================== 箱子 / 开箱 ====================
    'The box has already been opened'                                       => 'Этот ящик уже открыт',
    'Level insufficient, cannot open'                                       => 'Ваш уровень слишком низок, чтобы открыть этот кейс',
    'box_expired'                                                           => 'Ящик истёк',
    'box_open_success'                                                      => 'Ящик открыт',
    'price_cannot_be_empty'                                                 => 'Цена не может быть пустой',
    'exceed_box_open_times'                                                 => 'Превышен лимит открытия ящиков',
    'box_open_failed_try_later'                                             => 'Не удалось открыть ящик, повторите позже',
    'box_removed_choose_other'                                              => 'Этот кейс снят с продажи. Выберите другой',
    'box_open_limit_rest'                                                   => 'Достигнут лимит открытий кейсов. Сделайте перерыв и попробуйте позже',
    'box_sold_out'                                                          => 'Этот ящик распродан',

    // ==================== 箱子规则提示 ====================
    'box_tip_steam_login'                                                   => 'Войдите через Steam',
    'box_tip_once_per_account'                                              => 'Один шанс на аккаунт',
    'box_tip_later_cost_coins'                                              => 'Каждое следующее открытие стоит монет',
    'box_tip_free_opened'                                                   => 'Бесплатных открытий: %s',
    'box_tip_deposit_days_unlock'                                           => 'Пополните счёт в любые 3 дня из 7 для разблокировки (%s/3 выполнено)',
    'box_tip_deposit_weekly_reset'                                          => 'Сброс каждый понедельник в 00:00 — 1 шанс в неделю',
    'box_tip_vip_upgrade'                                                   => 'Ваш VIP {:vip} — пополните на {:amount} для VIP {:level}',
    'box_tip_vip_reached'                                                   => 'Ваш VIP %s — бесплатное открытие доступно',
    'box_tip_once_per_level'                                                => 'Один шанс на каждый уровень',
    'box_tip_daily_deposit_unlock'                                          => 'Пополните {:amount} сегодня для разблокировки — осталось {:diff}',
    'box_tip_daily_reached'                                                 => 'Пополнение {:amount} сегодня выполнено — доступно бесплатное открытие',
    'box_tip_daily_once'                                                    => '1 шанс в день, сброс в 00:00, не переносится',
    'box_tip_time_deposit_diff'                                             => 'Для разблокировки пополните {:amount} суммарно — вам нужно внести ещё {:diff}',
    'box_tip_time_days'                                                     => 'Доступно через {:days} дн. после регистрации — Обратный отсчёт: {:time}',

    // ==================== 幸运饰品 ====================
    'balance_insufficient'                                                  => 'Недостаточно средств',
    'commission_insufficient'                                               => 'Недостаточно средств на комиссионном балансе',

    // ==================== 支付 / 充值 / 卡密 ====================
    'discount_code_invalid'                                                 => 'Неверный промокод',
    'discount_code_available'                                               => 'Промокод действителен',
    'exchange_success'                                                      => 'Активация выполнена',
    'exchange_failed'                                                       => 'Активация не удалась',

    // ==================== ROLL 房 ====================
    'room_not_exist'                                                        => 'Rolls не найдены',
    'roll_not_started'                                                      => 'Rolls ещё не начался',
    'join_roll_room_success'                                                => 'Вы вошли в Rolls!',
    'already_joined_room'                                                   => 'Вы уже участвуете в этих Rolls',
    'join_failed_exchange_amount'                                           => 'Вход не удался, обменяйте ещё {:amount} для участия',
    'join_failed_time_exchange_amount'                                      => 'Вход не удался, обменяйте {:amount} в период {:start}-{:end} для участия',
    'not_meet_participation'                                                => 'Условия для участия не выполнены',
    'room_full'                                                             => 'В этих Rolls нет свободных мест.',
    'code_input_error_reenter'                                              => 'Ошибка ввода кода, введите заново',
    'room_ended'                                                            => 'Rolls завершены',
    'room_not_started'                                                      => 'Rolls ещё не начались',
    'room_disabled'                                                         => 'Rolls отключены',
    'only_anchor_invite_users'                                              => 'Участвовать могут только приглашённые стримером пользователи',
    'join_roll_failed_try_later'                                            => 'Не удалось войти в Rolls, повторите позже',

    // ==================== 任务 ====================
    'cannot_claim_reward_yet'                                               => 'Награду ещё нельзя получить~',

    // ==================== 用户信息 / 背包 / 提取 ====================
    'decompose_success'                                                     => 'Разбор выполнен',
    'decompose_failed'                                                      => 'Разбор не удался',
    'wrong_operation'                                                       => 'Неверная операция',
    'please_enter_valid_id'                                                 => 'Введите корректный номер удостоверения личности',
    'please_upload_photo'                                                   => 'Загрузите фотографию',
    'add_success_wait_review'                                               => 'Отправлено на проверку',
    'some_items_not_withdrawable'                                           => 'Некоторые предметы нельзя забрать',
    'withdraw_failed_bind_steam'                                            => 'Не удалось забрать предметы — сначала укажите Trade URL (ссылку на обмен)!',
    'withdraw_failed_try_later'                                             => 'Не удалось забрать предметы, повторите позже',
    'withdraw_recovery_permission_disabled'                                 => 'Ваш аккаунт не имеет права на вывод предметов',
    'apply_withdraw_success'                                                => 'Предметы отправлены! Проверьте предложение обмена в Steam и примите его вовремя.',
    'withdraw_failed'                                                       => 'Не удалось забрать предметы',
    'some_items_not_withdrawing'                                            => 'Некоторые предметы недоступны для получения',
    'withdrawing_cannot_cancel'                                             => 'Идёт отправка предметов, отменить нельзя',
    'info_exception_retry'                                                  => 'Что-то пошло не так, повторите попытку',
    'contains_withdrawing_items'                                            => 'Среди выбранных есть предметы, которые уже отправляются, выберите заново',
    'contains_withdrawn_items'                                              => 'Среди выбранных есть уже полученные предметы, выберите заново',
    'retrieve_need_min_recharge'                                            => 'Чтобы забрать предметы, пополните баланс минимум на $10.',
    'retrieve_gift_partial_success'                                         => 'Подарочные скины отправлены! Пополните баланс на $10, чтобы разблокировать остальные предметы.',
    'steam_inventory_private'                                               => 'Инвентарь Steam закрыт — откройте доступ (Public)',
    'trade_link_invalid'                                                    => 'Ссылка обмена недействительна — обновите её',
    'bind_steam_link_first'                                                 => 'Сначала привяжите ссылку Steam',

    // ==================== 礼品卡 ====================
    'please_fill_gift_number'                                               => 'Введите номер подарочной карты',
    'gift_card_in_use_retry'                                                => 'Эта подарочная карта сейчас используется, повторите позже',
    'please_enter_correct_gift_card'                                        => 'Введите корректный номер подарочной карты',
    'gift_card_fully_claimed'                                               => 'Награды по этой подарочной карте закончились',
    'gift_card_used'                                                        => 'Подарочная карта уже использована',
    'gift_card_expired'                                                     => 'Срок действия карты истёк',
    'gift_card_not_started'                                                 => 'Карта ещё не активирована',
    'not_anchor_subordinate_gift'                                           => 'Этот подарок могут получить только приглашённые стримером пользователи',
    'need_exchange_amount'                                                  => 'Обменяйте на {:amount}, чтобы участвовать',

    // ==================== 货币 / 签到 ====================
    'currency_param_error'                                                  => 'Ошибка параметра валюты',
    'switch_success'                                                        => 'Переключение выполнено',
    'already_signed_today'                                                  => 'Сегодня вы уже отметились',

    // ==================== 用户资料 / 邀请码 / 实名 ====================
    'exists_cannot_modify'                                                  => 'Уже существует, изменить нельзя',
    'bind_failed_steam_bound'                                               => 'Привязка не удалась, эта ссылка Steam уже привязана. Обратитесь в поддержку.',
    'invite_code_modify_limit'                                              => 'Достигнут лимит изменений кода‑приглашения',
    'invite_code_taken'                                                     => 'Код‑приглашения уже занят',
    'parent_invite_code_not_exist'                                          => 'Родительский код‑приглашения не найден',
    'parent_already_bound'                                                  => 'Вы уже привязали приглашающего, повторная привязка невозможна',
    'cannot_mutual_inviter'                                                 => 'Нельзя назначить друг друга приглашающими',
    'cannot_use_own_invite_code'                                            => 'Нельзя использовать собственный код‑приглашения',
    'nickname_taken'                                                        => 'Этот никнейм уже занят',
    'auth_failed_minor_prohibited'                                          => 'Проверка не пройдена. Несовершеннолетним использование сайта запрещено. Соблюдайте наши Условия использования.',

    // ==================== 其它服务 ====================
    'modify_data_failed'                                                    => 'Не удалось сохранить изменения',

    // ==================== 登录 / 注册扩展 ====================
    'please_enter_valid_account'                                            => 'Введите корректный аккаунт',
    'account_already_exists'                                                => 'Аккаунт уже существует',
    'account_or_password_error'                                             => 'Неверное имя пользователя или пароль',
    'captcha_invalid'                                                       => 'Неверный код подтверждения',
    'user_abnormal_contact_service'                                         => 'С вашим аккаунтом что-то не так, обратитесь в поддержку!',
    'third_platform_unsupported'                                            => 'Эта платформа входа через сторонний сервис не поддерживается',
    'steam_login_verify_failed'                                             => 'Не удалось подтвердить вход через Steam, войдите снова',
    'steam_login_replay'                                                    => 'Сессия входа Steam недействительна, войдите снова',

    // ==================== 上传 / 文件 ====================
    'file_info_error'                                                       => 'Некорректный файл',
    'check_server_permission'                                               => 'Проверьте права на чтение/запись на сервере!',
    'chunk_upload_success'                                                  => 'Часть файла успешно загружена',
    'file_name_error'                                                       => 'Некорректное имя файла',
    'file_rw_error'                                                         => 'Ошибка чтения/записи файла',
    'file_exception_reupload'                                               => 'С файлом что-то не так, загрузите его заново',
    'upload_success'                                                        => 'Успешно загружено',
    'download_url_required'                                                 => 'URL для загрузки не может быть пустым!',
    'write_file_failed'                                                     => 'Не удалось записать файл!',
    'file_max_size'                                                         => 'Максимальный размер файла: {:size}',
    'forbidden_file_type'                                                   => 'Этот тип файлов загружать нельзя',

    // ==================== 邮件 ====================
    'email_subject_captcha'                                                 => 'Код подтверждения',
    'captcha_expired_now'                                                   => 'Текущий код подтверждения истёк!',
    'all_emails_exceeded_limit'                                             => 'Для этого адреса достигнут лимит отправок: {:times}',
    'missing_required_info'                                                 => 'Отсутствует необходимая информация',
    'test_email_subject'                                                    => 'Тестовое письмо',
    'test_email_body'                                                       => 'Если вы видите это письмо, тест прошёл успешно!',

    // ==================== 操作频率 ====================
    'no_repeat_submit'                                                      => 'Повторная отправка запрещена',

    // ==================== 站内通知消息 (sys_message_log) ====================
    // 对战结果通知 (action=battle, action_url=对战ID)
    'notice_battle_win'                                                     => 'Вы победили в битве.',
    'notice_battle_lose'                                                    => 'Вы проиграли битву с минимальным отрывом.',
    // 对战超时无人参与自动取消退款通知
    'notice_battle_expire_cancel'                                           => 'Ваша битва отменена: никто не присоединился.',
    // 充值到账通知
    'notice_recharge_success'                                               => 'Пополнение прошло успешно! На ваш счёт зачислено {:amount} монет.',

    // ==================== 短信网关状态 ====================
    'sms_status_success'                                                    => 'SMS успешно отправлено',
    'sms_status_param_missing'                                              => 'Неполные параметры',
    'sms_status_server_unsupported'                                         => 'СМС не поддерживается на этом сервере. Включите curl или fsockets либо обратитесь к хостинг-провайдеру.',
    'sms_status_password_error'                                             => 'Неверный пароль',
    'sms_status_account_not_exist'                                          => 'Аккаунт не существует',
    'sms_status_balance_insufficient'                                       => 'Недостаточно средств',
    'sms_status_account_expired'                                            => 'Срок действия аккаунта истёк',
    'sms_status_ip_restricted'                                              => 'Ограничение по IP',
    'sms_status_sensitive_content'                                          => 'Содержит запрещённые слова',

    // ==================== 取回订单状态 ====================
    'recovery_status_pending_review'                                        => 'Ожидает проверки',
    'recovery_status_pending_shipment'                                      => 'Ожидает отправки',
    'recovery_status_shipping'                                              => 'Отправляется',
    'recovery_status_completed'                                             => 'Заказ завершён',
    'recovery_status_cancelled'                                             => 'Заказ отменён',
    'recovery_status_unknown'                                               => 'Статус недоступен, обратитесь в поддержку',

    // ==================== 内部异常消息 ====================
    'request_failed_with_code'                                              => 'Ошибка запроса код:{:code}',

    // ==================== 合约 ====================
    'contract_closed'                                                       => 'Контракт временно недоступен',
    'contract_item_count_error'                                             => 'Выберите от 3 до 10 предметов',
    'contract_item_price_error'                                             => 'Цена предмета должна быть в диапазоне от $0,30 до $1 000',
    'contract_bag_item_invalid'                                             => 'Выбранные предметы недоступны в рюкзаке',
    'contract_tier_not_exist'                                               => 'Уровень не существует',
    'contract_target_not_exist'                                             => 'Целевой предмет не существует',
    'contract_target_amount_out_range'                                      => 'Целевая сумма вне допустимого диапазона',
    'contract_goods_not_exist'                                              => 'Нет доступных предметов, попробуйте позже',
    'upgrade_hit_rate_out_range'                                            => 'Отображаемая вероятность вне допустимого диапазона (1%–80%)',
    'upgrade_cash_amount_error'                                             => 'Недопустимая сумма вложения',
    'upgrade_invest_empty'                                                  => 'Вложите предметы или укажите сумму',
    'upgrade_multiple_error'                                                => 'Недопустимый множитель',
    'upgrade_bag_item_invalid'                                              => 'Выбранный предмет недоступен в рюкзаке',
    'upgrade_target_empty'                                                  => 'Выберите целевой предмет',
    'upgrade_target_not_exist'                                              => 'Целевой предмет не существует',
    'upgrade_item_exceed'                                                   => 'Максимум {:num} предметов',
    'upgrade_log_note'                                                      => 'Апгрейд',

    // ==================== 接口错误码(与 app\common\library\Error 常量一致) ====================
    // JK_DONE
    '1'                                                                     => 'Запрос выполнен успешно',
    // JK_ERROR
    '0'                                                                     => 'Запрос не удался, повторите попытку позже',
    // JK_FORM_ERR
    '422'                                                                   => 'Неверные данные запроса',
    // JK_DATA_DUPLICATE
    '11000'                                                                 => 'Такие данные уже существуют',
    // JK_FAIL
    '12000'                                                                 => 'Запрос не удался, повторите попытку позже',
    // JK_DATA_ALREADY_EXIST
    '13000'                                                                 => 'Данные уже существуют',
    // JK_DATA_NOT_EXIST
    '13001'                                                                 => 'Данные не найдены',
    // JK_DATA_IS_DELETED
    '13002'                                                                 => 'Данные удалены',
    // JK_DATA_IS_DISABLE
    '13003'                                                                 => 'Данные отключены',
    // JK_DATA_STATUS_FORBID
    '13004'                                                                 => 'Действие недоступно в текущем статусе',
    // JK_DATA_CREATE_FAIL
    '13005'                                                                 => 'Не удалось создать данные',
    // JK_DATA_DELETE_FAIL
    '13006'                                                                 => 'Не удалось удалить данные',
    // JK_DATA_UPDATE_FAIL
    '13007'                                                                 => 'Не удалось обновить данные',
    // JK_DATA_SELECT_FAIL
    '13013'                                                                 => 'Не удалось получить данные',
    // JK_VALID_NO_UPDATE
    '13008'                                                                 => 'Изменений нет',
    // JK_VALID_FAIL
    '13009'                                                                 => 'Проверка содержимого запроса не пройдена',
    // JK_TOKEN_LOCK_FAIL
    '13010'                                                                 => 'Проверка токена не удалась',
    // JK_MONGO_FAIL
    '13011'                                                                 => 'Ошибка базы данных',
    // JK_REDIS_FAIL
    '13012'                                                                 => 'Ошибка кэша',
    // JK_ACTION_UNAUTHORIZED
    '80100401'                                                              => 'Токен не авторизован',
    // JK_ACTION_NOT_ALLOW
    '80100403'                                                              => 'Нет прав для выполнения операции',
    // JK_VALIDATION_FAILED
    '80100422'                                                              => 'Проверка параметров не пройдена',
    // JK_SYSTEM_MAINTENANCE
    '80100999'                                                              => 'Сайт находится на техническом обслуживании',
    // JK_ADMIN_TOKEN_HAS_UPDATED
    '80100810'                                                              => 'Токен сессии обновлён',
    // JK_CREATE_USER_FAIL
    '80101000'                                                              => 'Не удалось создать аккаунт',
    // JK_USER_NOT_EXIST
    '80101011'                                                              => 'Аккаунт не найден',
    // JK_USER_PASSWD_ERROR
    '80101013'                                                              => 'Неверный логин или пароль',
    // JK_MOBILE_PHONE_NOT_EXIST
    '80101020'                                                              => 'Номер телефона не найден',
    // JK_MOBILE_PHONE_ALREADY_USED
    '80101021'                                                              => 'Этот номер телефона уже используется',
    // JK_EMAIL_ALREADY_USED
    '80101022'                                                              => 'Этот email уже используется',
    // JK_INVITE_CODE_ERROR
    '80101023'                                                              => 'Неверный пригласительный код',
    // JK_INVITE_CODE_USE_COUNT_LIMIT
    '80101024'                                                              => 'Лимит использования пригласительного кода превышен',
    // JK_INVITE_CODE_REQUIRE
    '80101025'                                                              => 'Пригласительный код обязателен',
    // JK_EMAIL_DISABLE_USE
    '80101026'                                                              => 'Использование этого email временно недоступно',
    // JK_MOBILE_PHONE_DISABLE
    '80101027'                                                              => 'Использование этого номера временно недоступно',
    // JK_NICKNAME_ALREADY_USED
    '80101031'                                                              => 'Никнейм уже занят',
    // JK_MOBILE_PHONE_NOT_REGISTER
    '80101032'                                                              => 'Номер телефона не зарегистрирован',
    // JK_VALID_CODE_WRONG
    '80105000'                                                              => 'Неверный проверочный код',
    // JK_VALID_CODE_ALREADY_EXPIRED
    '80105001'                                                              => 'Проверочный код истек',
    // JK_VALID_CODE_NOT_EXPIRED
    '80105002'                                                              => 'Предыдущий код еще действителен',
    // JK_VALID_CODE_IS_SENDED
    '80105003'                                                              => 'Код уже отправлен',
    // JK_NOT_EXITS_MOBILE_PHONE
    '80105004'                                                              => 'Номер телефона не привязан',
    // JK_SMS_SEND_FAIL
    '80105021'                                                              => 'Не удалось отправить СМС-код',
    // JK_OPEN_API_RULE_ERROR
    '80105400'                                                              => 'Ошибка конфигурации правил API',
    // JK_OPEN_API_FORBID
    '80105401'                                                              => 'Доступ к OpenAPI запрещен',
    // JK_OPEN_API_PARAM_ERROR
    '80105402'                                                              => 'Ошибка параметра OpenAPI',
    // JK_NOT_ADULT
    '80106000'                                                              => 'Несовершеннолетним запрещено играть',
    // JK_IDCARD_NO_MATCH
    '80106001'                                                              => 'Имя не совпадает с данными документа',
    // JK_IDCARD_Format
    '80106002'                                                              => 'Неверный формат номера документа',
    // JK_IDCARD_NO_UPDATE
    '80106003'                                                              => 'Этот документ уже зарегистрирован, изменить нельзя',
    // JK_REALNAME_NO_NULL
    '80106004'                                                              => 'Настоящее имя не может быть пустым',
    // JK_ERR_BIRTHDAY_FORMAT
    '80106005'                                                              => 'Неверный формат даты рождения',
    // JK_CAPTCHA_CODE_ERROR
    '80105005'                                                              => 'Неверный каптча-код',
    // JK_NICKNAME_NOT_SAFE
    '80106008'                                                              => 'Введены недопустимые символы, попробуйте снова',
    // JK_USER_ODD
    '80106009'                                                              => 'С вашим аккаунтом что-то не так, обратитесь в поддержку',
    // JK_IDCARD_LIMIT
    '80106010'                                                              => 'Превышен лимит привязки удостоверений личности',
    // JK_REG_LIMIT
    '80106016'                                                              => 'Регистрация не удалась, обратитесь в поддержку',
    // JK_MOBILE_PHONE_IS_DESTROY
    '80106017'                                                              => 'Номер телефона деактивирован',
    // JK_EMAIL_IS_DESTROY
    '80106018'                                                              => 'Email деактивирован',
    // JK_RATELIMITER
    '429'                                                                   => 'Слишком много запросов, повторите позже',
    // JK_ID_CARD_VALID_LIMIT
    '80106019'                                                              => 'Превышен лимит попыток верификации личности',
    // JK_AIRMART_USER_EXIST
    '80106020'                                                              => 'Аккаунт уже привязан, повторная привязка запрещена',
    // JK_USER_DESTROY
    '80106021'                                                              => 'Аккаунт деактивирован',
    // JK_LOGIN_EXPIRE
    '80106022'                                                              => 'Сессия входа истекла',
    // JK_USER_PERMISSION_NOT_ALLOWED
    '80106026'                                                              => 'Система обновляется, повторите попытку позже',
    // JK_USER_SAFE_PASSWD_ERROR
    '80106028'                                                              => 'Неверный старый пароль',
    // JK_PASS_NOT_SAME
    '80106033'                                                              => 'Пароли должны совпадать',
    // JK_ACCOUNT_IS_DESTROY
    '80106034'                                                              => 'Этот аккаунт деактивирован',
    // JK_ACCOUNT_ALREADY_USED
    '80106035'                                                              => 'Этот аккаунт уже используется',
    // JK_VALID_NO_SHOW
    '13112'                                                                 => 'Нет контента для отображения',
    // JK_STEAM_URL
    '80106036'                                                              => 'Steam URL уже указан, изменить нельзя',
    // JK_STEAM_URL_STATUS
    '80106040'                                                              => 'С этим аккаунтом Steam что-то не так',
    // JK_STEAM_URL_STATUS_NO_EXITS
    '80106041'                                                              => 'Торговый аккаунт Steam не найден',
    // JK_USER_TYPE
    '80106042'                                                              => 'Неверный тип пользователя',
    // JK_BAD_REQUEST
    '80106044'                                                              => 'Недопустимый запрос',
];
