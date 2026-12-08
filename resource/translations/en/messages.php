<?php

return [
    // ==================== console 通用 - 上传与余额 ====================
    'Operation failed'                                                      => 'Operation failed',
    'Insufficient balance'                                                  => 'Insufficient balance',
    'No results were found'                                                 => 'No results found',
    'Upload files cannot exceed 20M'                                        => "Files can't be larger than 20 MB",

    // ==================== console 通知消息日志（sys_message_log）文案 ====================
    'System gift, Ⓖ Coins amount: +%s (Reason: %s)'                         => 'System gift, Coins amount: +%s (Reason: %s)',
    'System penalty, Ⓖ Coins amount: -%s (Reason: %s)'                      => 'System penalty, Coins amount: -%s (Reason: %s)',
    'Your avatar has been approved!'                                        => 'Your avatar has been approved!',
    'Your avatar is not compliant, please upload a new one!'                => "Your avatar didn't pass review. Please upload a new one!",
    'Deposit successful! Your %s Coins have been credited to your account!' => 'Deposit successful! Your %s Coins have been credited to your account.',
    'The Roll room you are in: %s has drawn the winner!'                    => 'Your Rolls round %s has drawn a winner!',

    // ==================== 通用提示 ====================
    'success'                                                               => 'Success',
    'operation_success'                                                     => 'Operation succeeded',
    'operation_failed'                                                      => 'Operation failed',
    'illegal_request'                                                       => 'Invalid request',
    'illegal_access'                                                        => 'Unauthorized access',
    'no_response'                                                           => 'No response',
    'param_error'                                                           => 'Parameter error',
    'invalid_param'                                                         => 'Invalid parameter',
    'please_try_again'                                                      => 'Please try again',
    'request_failed_try_later'                                              => 'Request failed, please try again later',
    'frequent_operation_try_later'                                          => 'Too many requests, please try again later.',
    'server_busy_try_later'                                                 => 'Server is busy, please retry later',
    'please_login'                                                          => 'Please log in',
    'upload_failed'                                                         => 'Upload failed',
    'get_failed'                                                            => 'Failed to retrieve',
    'get_success'                                                           => 'Retrieved successfully',
    'get_data_success'                                                      => 'Data obtained successfully',
    'data_not_exist'                                                        => 'Data does not exist',

    // ==================== 登录注册 / 账号 ====================
    'login_success'                                                         => 'Login successful',
    'register_success'                                                      => 'Registration successful',
    'logout_success'                                                        => 'Logout successful',
    'get_captcha'                                                           => 'Send verification code',
    'captcha_error'                                                         => 'Incorrect verification code',
    'graphic_captcha_error'                                                 => 'Incorrect captcha code',
    'user_not_exist'                                                        => 'User does not exist',
    'set_password_success'                                                  => 'Password set successfully',
    'reset_password_success'                                                => 'Password reset successful',
    'password_error'                                                        => 'Wrong password',
    // 已有英文键调用（保持兼容）
    'email_not_register'                                                    => 'Email is not registered',
    'error_type'                                                            => 'Type error',

    // ==================== 邮箱 / 短信验证码 ====================
    'use_valid_email'                                                       => 'Please use a valid email address',
    'not_registered_please_register'                                        => 'You are not registered, please sign up first',
    'operation_failed_use_other_login'                                      => 'Operation failed, please use another login method',
    'captcha_sent_success'                                                  => 'Verification code sent successfully!',
    'phone_number_incorrect'                                                => 'Incorrect phone number',
    'send_frequently'                                                       => 'Sending too frequently',
    'send_success'                                                          => 'Sent successfully',
    'send_failed_try_later'                                                 => 'Send failed, please try again later',

    // ==================== 对战 ====================
    'box_data_format_incorrect'                                             => 'Invalid case data format',
    'battle_create_failed_contact_service'                                  => 'Battle creation failed, please contact support',
    'max_eight_battles'                                                     => 'You can create or join up to eight battles at the same time, please try again later',
    'create_failed_try_later'                                               => 'Creation failed, please try again later!',
    'selected_box_cannot_battle'                                            => 'Selected case cannot be used for battle',
    's_coin_insufficient'                                                   => 'Insufficient balance to create a battle.',
    'create_room_success'                                                   => 'Room created successfully',
    'create_room_failed'                                                    => 'Failed to create room',
    'copy_room_success'                                                     => 'Room link copied',
    'copy_room_failed'                                                      => "Couldn't copy the room link",
    'battle_create_failed_try_later'                                        => 'Battle creation failed, please try again later',
    'room_too_hot_try_later'                                                => 'The room is too busy, please try again later',
    'join_battle_success'                                                   => 'Joined battle successfully',
    'join_battle_failed_try_later'                                          => 'Failed to join battle, please try again later!',
    'cancel_success'                                                        => 'Cancelled successfully',
    'exit_success'                                                          => 'Exited successfully',
    'update_status_failed'                                                  => 'Failed to update status',
    'create_battle_failed'                                                  => 'Failed to create battle',
    'already_joined_battle'                                                 => 'You have already joined this battle',
    'battle_starting'                                                       => 'Battle is starting',
    'battle_ended'                                                          => 'Battle has ended',
    'join_battle_failed'                                                    => "Couldn't join the battle",
    'participants_full'                                                     => 'Participant slots are full',
    'battle_not_exist'                                                      => 'Battle does not exist',
    'battle_started_cannot_cancel'                                          => 'Battle has started and cannot be cancelled',
    'cancel_failed'                                                         => 'Cancellation failed',
    'not_joined_battle'                                                     => 'You have not joined this battle',
    'exit_failed_refresh'                                                   => 'Exit failed, please refresh',

    // ==================== 箱子 / 开箱 ====================
    'The box has already been opened'                                       => "You've already opened this case today. Come back tomorrow.",
    'Level insufficient, cannot open'                                       => 'Your level is too low to open this case',
    'box_expired'                                                           => 'Case has expired',
    'box_open_success'                                                      => 'Case opened successfully',
    'price_cannot_be_empty'                                                 => 'Price cannot be empty',
    'exceed_box_open_times'                                                 => "You've exceeded the case-opening limit",
    'box_open_failed_try_later'                                             => 'Failed to open case, please try again later',
    'box_removed_choose_other'                                              => 'This case has been removed. Please choose another one.',
    'box_open_limit_rest'                                                   => "You've hit the case-opening limit. Take a break and try again later",
    'box_sold_out'                                                          => 'This case is sold out',

    // ==================== 箱子规则提示 ====================
    'box_tip_steam_login'                                                   => 'Sign in with Steam',
    'box_tip_once_per_account'                                              => 'One chance per account',
    'box_tip_later_cost_coins'                                              => 'Further opens cost Coins',
    'box_tip_free_opened'                                                   => 'Free opens used: %s',
    'box_tip_deposit_days_unlock'                                           => 'Deposit on any 3 days within 7 days to unlock (%s/3 done)',
    'box_tip_deposit_weekly_reset'                                          => 'Resets every Monday at 00:00 — 1 chance per week',
    'box_tip_vip_upgrade'                                                   => 'You are VIP {:vip} — deposit {:amount} more to reach VIP {:level}',
    'box_tip_vip_reached'                                                   => 'You are VIP %s — free open unlocked',
    'box_tip_once_per_level'                                                => 'One chance per level',
    'box_tip_daily_deposit_unlock'                                          => 'Deposit {:amount} today to unlock — {:diff} to go',
    'box_tip_daily_reached'                                                 => "Today's deposit of {:amount} meets the requirement — free open unlocked",
    'box_tip_daily_once'                                                    => '1 chance per day, resets at 00:00 and expires',
    'box_tip_time_deposit_diff'                                             => 'Deposit {:amount} in total to unlock — you still need to deposit {:diff}',
    'box_tip_time_days'                                                     => 'Available {:days} days after registration — Countdown: {:time}',

    // ==================== 幸运饰品 ====================
    'balance_insufficient'                                                  => 'Insufficient balance',
    'commission_insufficient'                                               => 'Insufficient commission balance',

    // ==================== 支付 / 充值 / 卡密 ====================
    'discount_code_invalid'                                                 => 'Invalid promo code',
    'discount_code_available'                                               => 'Promo code is valid',
    'exchange_success'                                                      => 'Redeemed successfully',
    'exchange_failed'                                                       => 'Redemption failed',

    // ==================== ROLL 房 ====================
    'room_not_exist'                                                        => 'Rolls round not found',
    'roll_not_started'                                                      => 'The Rolls round has not started yet',
    'join_roll_room_success'                                                => 'Joined Rolls successfully!',
    'already_joined_room'                                                   => 'You have already joined this Rolls',
    'join_failed_exchange_amount'                                           => "Couldn't join — redeem {:amount} more to take part",
    'join_failed_time_exchange_amount'                                      => "Couldn't join — redeem {:amount} more between {:start} and {:end} to take part",
    'not_meet_participation'                                                => 'Participation conditions not met',
    'room_full'                                                             => 'This Rolls room is full.',
    'code_input_error_reenter'                                              => 'Incorrect passcode, please re-enter',
    'room_ended'                                                            => 'The Rolls round has ended',
    'room_not_started'                                                      => 'The Rolls round has not started',
    'room_disabled'                                                         => 'The Rolls round is disabled',
    'only_anchor_invite_users'                                              => 'Only users invited by the streamer can participate',
    'join_roll_failed_try_later'                                            => 'Failed to join Rolls, please try again later',

    // ==================== 任务 ====================
    'cannot_claim_reward_yet'                                               => "The reward isn't ready to claim yet",

    // ==================== 用户信息 / 背包 / 提取 ====================
    'decompose_success'                                                     => 'Dismantled successfully',
    'decompose_failed'                                                      => 'Failed to dismantle',
    'wrong_operation'                                                       => 'Invalid operation',
    'please_enter_valid_id'                                                 => 'Please enter a valid ID number',
    'please_upload_photo'                                                   => 'Please upload photo',
    'add_success_wait_review'                                               => 'Submitted for review',
    'some_items_not_withdrawable'                                           => 'Some items cannot be claimed',
    'withdraw_failed_bind_steam'                                            => "Couldn't send your items — set your Trade URL first!",
    'withdraw_failed_try_later'                                             => "Couldn't send your items, please try again later",
    'withdraw_recovery_permission_disabled'                                 => 'Your account does not have withdrawal permission',
    'apply_withdraw_success'                                                => 'Items sent! Check your Steam trade offer and accept it before it expires.',
    'withdraw_failed'                                                       => "Couldn't send your items",
    'some_items_not_withdrawing'                                            => 'Some items are not available to claim',
    'withdrawing_cannot_cancel'                                             => 'Items are being sent and cannot be cancelled',
    'info_exception_retry'                                                  => 'Something went wrong with this request, please try again',
    'contains_withdrawing_items'                                            => 'Selection contains items that are already being sent, please re-select',
    'contains_withdrawn_items'                                              => 'Selection contains items that have already been claimed, please re-select',
    'retrieve_need_min_recharge'                                            => 'You need to deposit at least $10 before you can claim items.',
    'retrieve_gift_partial_success'                                         => 'Gift skins claimed. Deposit $10 to unlock the rest.',
    'steam_inventory_private'                                               => 'Your Steam inventory is private — please set it to Public',
    'trade_link_invalid'                                                    => 'Invalid trade link, please update it',
    'bind_steam_link_first'                                                 => 'Please bind your Steam link first',

    // ==================== 礼品卡 ====================
    'please_fill_gift_number'                                               => 'Please enter gift card number',
    'gift_card_in_use_retry'                                                => 'This gift card is in use, please try again later',
    'please_enter_correct_gift_card'                                        => 'Please enter valid gift card number',
    'gift_card_fully_claimed'                                               => 'Gift card rewards are exhausted',
    'gift_card_used'                                                        => 'Gift card has been used',
    'gift_card_expired'                                                     => 'Gift card has expired',
    'gift_card_not_started'                                                 => 'Gift card is not yet active',
    'not_anchor_subordinate_gift'                                           => 'Only users invited by this streamer can claim this gift',
    'need_exchange_amount'                                                  => 'Redeem {:amount} to qualify',

    // ==================== 货币 / 签到 ====================
    'currency_param_error'                                                  => 'Currency parameter error',
    'switch_success'                                                        => 'Switched successfully',
    'already_signed_today'                                                  => 'You have already checked in today',

    // ==================== 用户资料 / 邀请码 / 实名 ====================
    'exists_cannot_modify'                                                  => 'Already exists and cannot be changed',
    'bind_failed_steam_bound'                                               => "Couldn't link: this Trade URL is already in use. Contact support if you need help.",
    'invite_code_modify_limit'                                              => 'Invite code modification limit reached',
    'invite_code_taken'                                                     => 'Invite code is already taken',
    'parent_invite_code_not_exist'                                          => 'Parent invite code does not exist',
    'parent_already_bound'                                                  => 'You have already bound an inviter and cannot rebind',
    'cannot_mutual_inviter'                                                 => 'Cannot set each other as inviter',
    'cannot_use_own_invite_code'                                            => 'Cannot use your own invite code',
    'nickname_taken'                                                        => 'This nickname is already taken',
    'auth_failed_minor_prohibited'                                          => 'Authentication failed. Minors are prohibited from using this website. Please abide by our Terms of Service.',

    // ==================== 其它服务 ====================
    'modify_data_failed'                                                    => "Couldn't save changes",

    // ==================== 登录 / 注册扩展 ====================
    'please_enter_valid_account'                                            => 'Please enter a valid account',
    'account_already_exists'                                                => 'Account already exists',
    'account_or_password_error'                                             => 'Incorrect username or password',
    'captcha_invalid'                                                       => 'Invalid verification code',
    'user_abnormal_contact_service'                                         => 'Your account is not in good standing. Please contact support!',
    'third_platform_unsupported'                                            => 'This third-party login platform is not supported',
    'steam_login_verify_failed'                                             => 'Steam login verification failed, please sign in again',
    'steam_login_replay'                                                    => 'Steam login session is invalid, please sign in again',

    // ==================== 上传 / 文件 ====================
    'file_info_error'                                                       => 'Invalid file',
    'check_server_permission'                                               => 'Please check server read/write permissions!',
    'chunk_upload_success'                                                  => 'File part uploaded successfully',
    'file_name_error'                                                       => 'Invalid file name',
    'file_rw_error'                                                         => "Couldn't read or write the file",
    'file_exception_reupload'                                               => 'Something went wrong with this file, please upload it again',
    'upload_success'                                                        => 'Upload successful',
    'download_url_required'                                                 => 'Download URL cannot be empty!',
    'write_file_failed'                                                     => "Couldn't write the file!",
    'file_max_size'                                                         => 'Maximum file size: {:size}',
    'forbidden_file_type'                                                   => "This file type can't be uploaded",

    // ==================== 邮件 ====================
    'email_subject_captcha'                                                 => 'Verification Code',
    'captcha_expired_now'                                                   => 'Current verification code has expired!',
    'all_emails_exceeded_limit'                                             => 'This email address has hit its limit of {:times} sends',
    'missing_required_info'                                                 => 'Missing required information',
    'test_email_subject'                                                    => 'Test Email',
    'test_email_body'                                                       => 'If you see this email, the test was successful!',

    // ==================== 操作频率 ====================
    'no_repeat_submit'                                                      => 'Repeated submission is not allowed',

    // ==================== 站内通知消息 (sys_message_log) ====================
    // 对战结果通知 (action=battle, action_url=对战ID)
    'notice_battle_win'                                                     => 'You won the battle.',
    'notice_battle_lose'                                                    => 'You narrowly lost the battle.',
    // 对战超时无人参与自动取消退款通知
    'notice_battle_expire_cancel'                                           => 'Your battle has been cancelled because no one joined.',
    // 充值到账通知
    'notice_recharge_success'                                               => 'Deposit successful! Your {:amount} Coins have been credited to your account.',

    // ==================== 短信网关状态 ====================
    'sms_status_success'                                                    => 'SMS sent successfully',
    'sms_status_param_missing'                                              => 'Missing parameters',
    'sms_status_server_unsupported'                                         => 'SMS is not supported by this server. Please enable curl or fsockets, or contact your hosting provider.',
    'sms_status_password_error'                                             => 'Incorrect password',
    'sms_status_account_not_exist'                                          => 'Account does not exist',
    'sms_status_balance_insufficient'                                       => 'Insufficient balance',
    'sms_status_account_expired'                                            => 'Account has expired',
    'sms_status_ip_restricted'                                              => 'IP address restricted',
    'sms_status_sensitive_content'                                          => 'Content contains sensitive words',

    // ==================== 取回订单状态 ====================
    'recovery_status_pending_review'                                        => 'Pending review',
    'recovery_status_pending_shipment'                                      => 'Pending shipment',
    'recovery_status_shipping'                                              => 'Shipping',
    'recovery_status_completed'                                             => 'Order completed',
    'recovery_status_cancelled'                                             => 'Order cancelled',
    'recovery_status_unknown'                                               => 'Status unavailable, please contact support',

    // ==================== 内部异常消息 ====================
    'request_failed_with_code'                                              => 'Request failed, code: {:code}',

    // ==================== 合约 ====================
    'contract_closed'                                                       => 'Contract is temporarily unavailable',
    'contract_item_count_error'                                             => 'Please select 3 to 10 items',
    'contract_item_price_error'                                             => 'Item price must be between $0.30 and $1,000',
    'contract_bag_item_invalid'                                             => 'Selected items are not available in your inventory',
    'contract_tier_not_exist'                                               => 'Tier does not exist',
    'contract_target_not_exist'                                             => 'Target item does not exist',
    'contract_target_amount_out_range'                                      => 'Target amount is outside the allowed range',
    'contract_goods_not_exist'                                              => 'No item available, please try again later',
    'upgrade_hit_rate_out_range'                                            => 'Displayed probability is outside the allowed range (1%–80%)',
    'upgrade_cash_amount_error'                                             => 'Invalid investment amount',
    'upgrade_invest_empty'                                                  => 'Please invest items or amount',
    'upgrade_multiple_error'                                                => 'Invalid multiplier',
    'upgrade_bag_item_invalid'                                              => 'The selected item is not available in your inventory',
    'upgrade_target_empty'                                                  => 'Please select target item(s)',
    'upgrade_target_not_exist'                                              => 'Target item does not exist',
    'upgrade_item_exceed'                                                   => 'You can select up to {:num} items',
    'upgrade_log_note'                                                      => 'Upgrade',

    // ==================== 接口错误码(与 app\common\library\Error 常量一致) ====================
    // JK_DONE
    '1'                                                                     => 'Request succeeded',
    // JK_ERROR
    '0'                                                                     => 'Request failed, please try again later',
    // JK_FORM_ERR
    '422'                                                                   => 'Invalid request data',
    // JK_DATA_DUPLICATE
    '11000'                                                                 => 'This data already exists',
    // JK_FAIL
    '12000'                                                                 => 'Request failed, please try again later',
    // JK_DATA_ALREADY_EXIST
    '13000'                                                                 => 'Data already exists',
    // JK_DATA_NOT_EXIST
    '13001'                                                                 => 'Data does not exist',
    // JK_DATA_IS_DELETED
    '13002'                                                                 => 'Data has been deleted',
    // JK_DATA_IS_DISABLE
    '13003'                                                                 => 'Data is disabled',
    // JK_DATA_STATUS_FORBID
    '13004'                                                                 => "This action isn't allowed in the current status",
    // JK_DATA_CREATE_FAIL
    '13005'                                                                 => 'Failed to create data',
    // JK_DATA_DELETE_FAIL
    '13006'                                                                 => 'Failed to delete data',
    // JK_DATA_UPDATE_FAIL
    '13007'                                                                 => 'Failed to update data',
    // JK_DATA_SELECT_FAIL
    '13013'                                                                 => 'Failed to query data',
    // JK_VALID_NO_UPDATE
    '13008'                                                                 => 'Nothing was changed',
    // JK_VALID_FAIL
    '13009'                                                                 => 'Request content validation failed',
    // JK_TOKEN_LOCK_FAIL
    '13010'                                                                 => 'Token verification failed',
    // JK_MONGO_FAIL
    '13011'                                                                 => 'Database exception',
    // JK_REDIS_FAIL
    '13012'                                                                 => 'Cache error',
    // JK_ACTION_UNAUTHORIZED
    '80100401'                                                              => 'Unauthorized token',
    // JK_ACTION_NOT_ALLOW
    '80100403'                                                              => 'No operation permission',
    // JK_VALIDATION_FAILED
    '80100422'                                                              => 'Parameter validation failed',
    // JK_SYSTEM_MAINTENANCE
    '80100999'                                                              => 'Site under maintenance',
    // JK_ADMIN_TOKEN_HAS_UPDATED
    '80100810'                                                              => 'Your session token has been refreshed',
    // JK_CREATE_USER_FAIL
    '80101000'                                                              => 'Account creation failed',
    // JK_USER_NOT_EXIST
    '80101011'                                                              => 'Account does not exist',
    // JK_USER_PASSWD_ERROR
    '80101013'                                                              => 'Incorrect username or password',
    // JK_MOBILE_PHONE_NOT_EXIST
    '80101020'                                                              => 'Mobile number does not exist',
    // JK_MOBILE_PHONE_ALREADY_USED
    '80101021'                                                              => 'Mobile number is already in use',
    // JK_EMAIL_ALREADY_USED
    '80101022'                                                              => 'Email address is already in use',
    // JK_INVITE_CODE_ERROR
    '80101023'                                                              => 'Invalid invitation code',
    // JK_INVITE_CODE_USE_COUNT_LIMIT
    '80101024'                                                              => 'Invitation code usage limit exceeded',
    // JK_INVITE_CODE_REQUIRE
    '80101025'                                                              => 'Invitation code is required',
    // JK_EMAIL_DISABLE_USE
    '80101026'                                                              => 'This email address is not available',
    // JK_MOBILE_PHONE_DISABLE
    '80101027'                                                              => 'This mobile number is not available',
    // JK_NICKNAME_ALREADY_USED
    '80101031'                                                              => 'Nickname is already taken',
    // JK_MOBILE_PHONE_NOT_REGISTER
    '80101032'                                                              => 'Mobile number is not registered',
    // JK_VALID_CODE_WRONG
    '80105000'                                                              => 'Incorrect verification code',
    // JK_VALID_CODE_ALREADY_EXPIRED
    '80105001'                                                              => 'This verification code is no longer valid',
    // JK_VALID_CODE_NOT_EXPIRED
    '80105002'                                                              => 'Your previous verification code is still valid',
    // JK_VALID_CODE_IS_SENDED
    '80105003'                                                              => 'A verification code has already been sent',
    // JK_NOT_EXITS_MOBILE_PHONE
    '80105004'                                                              => 'No mobile number linked',
    // JK_SMS_SEND_FAIL
    '80105021'                                                              => 'Failed to send SMS verification code',
    // JK_OPEN_API_RULE_ERROR
    '80105400'                                                              => 'API rule configuration error',
    // JK_OPEN_API_FORBID
    '80105401'                                                              => 'OpenAPI access forbidden',
    // JK_OPEN_API_PARAM_ERROR
    '80105402'                                                              => 'OpenAPI parameter error',
    // JK_NOT_ADULT
    '80106000'                                                              => 'Minors are prohibited from gaming',
    // JK_IDCARD_NO_MATCH
    '80106001'                                                              => "The name doesn't match the ID",
    // JK_IDCARD_Format
    '80106002'                                                              => 'Invalid ID number format',
    // JK_IDCARD_NO_UPDATE
    '80106003'                                                              => 'This ID is already registered and cannot be changed',
    // JK_REALNAME_NO_NULL
    '80106004'                                                              => 'Real name cannot be empty',
    // JK_ERR_BIRTHDAY_FORMAT
    '80106005'                                                              => 'Invalid birthday format',
    // JK_CAPTCHA_CODE_ERROR
    '80105005'                                                              => 'Incorrect captcha code',
    // JK_NICKNAME_NOT_SAFE
    '80106008'                                                              => 'Input contains unsupported characters, please try again',
    // JK_USER_ODD
    '80106009'                                                              => 'Your account is not in good standing. Please contact support',
    // JK_IDCARD_LIMIT
    '80106010'                                                              => 'This ID is linked to too many accounts',
    // JK_REG_LIMIT
    '80106016'                                                              => 'Registration failed, please contact support',
    // JK_MOBILE_PHONE_IS_DESTROY
    '80106017'                                                              => 'This mobile number has been deactivated',
    // JK_EMAIL_IS_DESTROY
    '80106018'                                                              => 'This email address has been deactivated',
    // JK_RATELIMITER
    '429'                                                                   => 'Too many requests, please try again later',
    // JK_ID_CARD_VALID_LIMIT
    '80106019'                                                              => 'Real-name verification attempts exceeded',
    // JK_AIRMART_USER_EXIST
    '80106020'                                                              => 'This account is already linked and cannot be relinked',
    // JK_USER_DESTROY
    '80106021'                                                              => 'Account has been deactivated',
    // JK_LOGIN_EXPIRE
    '80106022'                                                              => 'Login session expired',
    // JK_USER_PERMISSION_NOT_ALLOWED
    '80106026'                                                              => 'System upgrading, please try again later',
    // JK_USER_SAFE_PASSWD_ERROR
    '80106028'                                                              => 'Original password is incorrect',
    // JK_PASS_NOT_SAME
    '80106033'                                                              => 'The two passwords must match',
    // JK_ACCOUNT_IS_DESTROY
    '80106034'                                                              => 'This account has been deactivated',
    // JK_ACCOUNT_ALREADY_USED
    '80106035'                                                              => 'This account is already in use',
    // JK_VALID_NO_SHOW
    '13112'                                                                 => 'No content to display',
    // JK_STEAM_URL
    '80106036'                                                              => 'A Steam URL is already set and cannot be changed',
    // JK_STEAM_URL_STATUS
    '80106040'                                                              => "There's a problem with this Steam account",
    // JK_STEAM_URL_STATUS_NO_EXITS
    '80106041'                                                              => 'Steam trading account not found',
    // JK_USER_TYPE
    '80106042'                                                              => 'Incorrect user type',
    // JK_BAD_REQUEST
    '80106044'                                                              => 'Invalid request',
];
