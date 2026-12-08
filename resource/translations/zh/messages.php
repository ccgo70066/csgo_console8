<?php

return [
    // ==================== console 通用 - 上传与余额 ====================
    'Operation failed'                                                 => '操作失败',
    'Insufficient balance'                                             => '余额不足',
    'No results were found'                                            => '未找到结果',
    'Upload files cannot exceed 20M'                                   => '上传文件不能超过20M',

    // ==================== console 通知消息日志（sys_message_log）文案 ====================
    'System gift, Ⓖ Coins amount: +%s (Reason: %s)'                    => '系统赠送，Ⓖ币数量:+%s(原因：%s)',
    'System penalty, Ⓖ Coins amount: -%s (Reason: %s)'                 => '系统惩罚，Ⓖ币数量:-%s(原因：%s)',
    'Your avatar has been approved!'                                    => '您上传的头像已审核通过！',
    'Your avatar is not compliant, please upload a new one!'            => '您上传的头像不合规，请重新上传！',
    'Deposit successful! Your %s Coins have been credited to your account!' => '充值成功，您的%sⒼ币已到账！',
    'The Roll room you are in: %s has drawn the winner!'                => '您所在的Roll房：%s已经开奖',

    // ==================== 通用提示 ====================
    'success'                              => '成功',
    'operation_success'                    => '操作成功',
    'operation_failed'                     => '操作失败',
    'illegal_request'                      => '非法请求',
    'illegal_access'                       => '非法访问',
    'no_response'                          => '暂无响应',
    'param_error'                          => '参数错误',
    'invalid_param'                        => '参数无效',
    'please_try_again'                     => '请再试一次',
    'request_failed_try_later'             => '请求失败，请稍后再试',
    'frequent_operation_try_later'         => '操作频繁，请稍后再试！',
    'server_busy_try_later'                => '服务器开小差,请稍后重试',
    'please_login'                         => '请登录',
    'upload_failed'                        => '上传失败',
    'get_failed'                           => '获取失败',
    'get_success'                          => '获取成功',
    'get_data_success'                     => '获取数据成功',
    'data_not_exist'                       => '数据不存在',

    // ==================== 登录注册 / 账号 ====================
    'login_success'                        => '登录成功',
    'register_success'                     => '注册成功',
    'logout_success'                       => '退出成功',
    'get_captcha'                          => '获取验证码',
    'captcha_error'                        => '验证码错误',
    'graphic_captcha_error'                => '图形验证码错误',
    'user_not_exist'                       => '用户不存在',
    'set_password_success'                 => '设置密码成功',
    'reset_password_success'               => '重置密码成功',
    'password_error'                       => '密码错误',

    // 已有英文键调用（保持兼容）
    'email_not_register'                   => '邮箱未注册',
    'error_type'                           => '类型错误',

    // ==================== 邮箱 / 短信验证码 ====================
    'use_valid_email'                      => '请使用正确邮箱',
    'not_registered_please_register'       => '您还未注册，请您先注册',
    'operation_failed_use_other_login'     => '操作失败，请使用其他登录方式',
    'captcha_sent_success'                 => '验证码发送成功！',
    'phone_number_incorrect'               => '手机号不正确',
    'send_frequently'                      => '发送频繁',
    'send_success'                         => '发送成功',
    'send_failed_try_later'                => '发送失败，请稍后再试',

    // ==================== 对战 ====================
    'box_data_format_incorrect'            => '箱子数据格式不正确',
    'battle_create_failed_contact_service' => '对战创建失败,请联系客服',
    'max_eight_battles'                    => '您最大可同时参与或创建八场对战，请稍后再试',
    'create_failed_try_later'              => '创建失败请稍后再试！',
    'selected_box_cannot_battle'           => '选择的箱子不可参与对战',
    's_coin_insufficient'                  => '余额不足，创建失败',
    'create_room_success'                  => '创建房间成功',
    'create_room_failed'                   => '创建房间失败',
    'copy_room_success'                    => '复制房间成功',
    'copy_room_failed'                     => '复制房间失败',
    'battle_create_failed_try_later'       => '对战创建失败请稍后再试',
    'room_too_hot_try_later'               => '房间太火爆了，请稍后再试',
    'join_battle_success'                  => '加入对战成功',
    'join_battle_failed_try_later'         => '加入对战失败,请稍后再试！',
    'cancel_success'                       => '取消成功',
    'exit_success'                         => '退出成功',
    'update_status_failed'                 => '更新状态失败',
    'create_battle_failed'                 => '创建对战失败',
    'already_joined_battle'                => '您已参加该对战',
    'battle_starting'                      => '对战正在开始',
    'battle_ended'                         => '对战已结束',
    'join_battle_failed'                   => '参加对战失败',
    'participants_full'                    => '参与人员已满',
    'battle_not_exist'                     => '对战不存在',
    'battle_started_cannot_cancel'         => '对战已开始,无法取消',
    'cancel_failed'                        => '取消失败',
    'not_joined_battle'                    => '你未参加该对战',
    'exit_failed_refresh'                  => '退出失败,请刷新',

    // ==================== 箱子 / 开箱 ====================
    'The box has already been opened'      => '今天已开过,请明日再来',
    'Level insufficient, cannot open'      => '等级不足，无法开启',
    'box_expired'                          => '箱子已失效',
    'box_open_success'                     => '开箱成功',
    'price_cannot_be_empty'                => '价格不允许为空',
    'exceed_box_open_times'                => '超过开箱次数',
    'box_open_failed_try_later'            => '开箱失败,请稍后再试',
    'box_removed_choose_other'             => '箱子已下架，请选择其他箱子',
    'box_open_limit_rest'                  => '开箱限制，请休息一下',
    'box_sold_out'                         => '该箱子已售罄',

    // ==================== 箱子规则提示 ====================
    'box_tip_steam_login'                  => '完成 Steam 登录',
    'box_tip_once_per_account'             => '每个账号仅限 1 次',
    'box_tip_later_cost_coins'             => '后续开启需消耗平台币',
    'box_tip_free_opened'                  => '已免费开启：%s 次',
    'box_tip_deposit_days_unlock'          => '7 天内任意 3 天充值即解锁（已完成 %s/3）',
    'box_tip_deposit_weekly_reset'         => '每周一 0 点重置，每周 1 次机会',
    'box_tip_vip_upgrade'                  => '当前 VIP {:vip}，再充值 {:amount} 升到 VIP {:level}',
    'box_tip_vip_reached'                  => '当前 VIP %s，已解锁免费开启',
    'box_tip_once_per_level'               => '每个等级仅 1 次机会',
    'box_tip_daily_deposit_unlock'         => '今日累计充值 {:amount} 解锁，还差 {:diff}',
    'box_tip_daily_reached'                => '今日累计充值 {:amount} 已达标，可免费开启',
    'box_tip_daily_once'                   => '每日 1 次，0 点重置，过期作废',
    'box_tip_time_deposit_diff'            => '累计充值{:amount}开启，您需要充值{:diff}',
    'box_tip_time_days'                    => '注册{:days}天后可以开启，倒计时：{:time}',

    // ==================== 幸运饰品 ====================
    'balance_insufficient'                 => '余额不足',
    'commission_insufficient'              => '返佣余额不足',

    // ==================== 支付 / 充值 / 卡密 ====================
    'discount_code_invalid'                => '优惠码无效',
    'discount_code_available'              => '优惠码可用',
    'exchange_success'                     => '兑换成功',
    'exchange_failed'                      => '兑换失败',

    // ==================== ROLL 房 ====================
    'room_not_exist'                       => '房间不存在',
    'roll_not_started'                     => 'Roll 暂未开始',
    'join_roll_room_success'               => '加入ROLL房成功！',
    'already_joined_room'                  => '您已加入该房间',
    'join_failed_exchange_amount'          => '参与失败,再兑换{:amount}金额参与',
    'join_failed_time_exchange_amount'     => '参与失败,在{:start}-{:end}时间内再兑换{:amount}金额参与',
    'not_meet_participation'               => '不满足参与条件',
    'room_full'                            => '该房间人数已经满了.',
    'code_input_error_reenter'             => '口令输入错误，请重新输入',
    'room_ended'                           => '房间已结束',
    'room_not_started'                     => '房间未开始',
    'room_disabled'                        => '房间已禁用',
    'only_anchor_invite_users'             => '仅限主播邀请用户参与',
    'join_roll_failed_try_later'           => '加入Roll失败，请稍后再试',

    // ==================== 任务 ====================
    'cannot_claim_reward_yet'              => '还不能领取奖励哦~',

    // ==================== 用户信息 / 背包 / 提取 ====================
    'decompose_success'                    => '分解成功',
    'decompose_failed'                     => '分解失败',
    'wrong_operation'                      => '错误操作',
    'please_enter_valid_id'                => '请输入有效的身份证号',
    'please_upload_photo'                  => '请上传照片',
    'add_success_wait_review'              => '添加成功,请等待审核',
    'some_items_not_withdrawable'          => '部分饰品处于不可提取状态中',
    'withdraw_failed_bind_steam'           => '提取失败，请先绑定Steam链接！',
    'withdraw_failed_try_later'            => '提取失败，请稍后再试',
    'withdraw_recovery_permission_disabled' => '当前账号无提取权限',
    'apply_withdraw_success'               => '提取成功，请注意steam报价，及时查收！',
    'withdraw_failed'                      => '提取失败',
    'some_items_not_withdrawing'           => '部分饰品未处于提取状态中',
    'withdrawing_cannot_cancel'            => '饰品提取正在执行中，无法取消',
    'info_exception_retry'                 => '信息异常,请重试',
    'contains_withdrawing_items'           => '包含提取中的饰品,请重新选择',
    'contains_withdrawn_items'             => '包含已提取的饰品,请重新选择',
    'retrieve_need_min_recharge'           => '充值达到10$才能提取',
    'retrieve_gift_partial_success'        => 'Gift饰品已提取，充值10$解锁其余饰品',
    'steam_inventory_private'              => 'Steam 库存未公开，请将库存隐私设为公开',
    'trade_link_invalid'                   => '交易链接无效，请更新交易链接',
    'bind_steam_link_first'                => '请先绑定Steam链接',

    // ==================== 礼品卡 ====================
    'please_fill_gift_number'              => '请填写礼品号',
    'gift_card_in_use_retry'               => '此礼品卡正在被使用，请稍后重试',
    'please_enter_correct_gift_card'       => '请输入正确的礼品卡号',
    'gift_card_fully_claimed'              => '礼品卡已领完',
    'gift_card_used'                       => '礼品卡已被使用',
    'gift_card_expired'                    => '礼品卡已过期',
    'gift_card_not_started'                => '礼品卡号未开始',
    'not_anchor_subordinate_gift'          => '您还不是主播的下级暂无法领取该礼品',
    'need_exchange_amount'                 => '需兑换{:amount}金额',

    // ==================== 货币 / 签到 ====================
    'currency_param_error'                 => '货币参数错误',
    'switch_success'                       => '切换成功',
    'already_signed_today'                 => '今天已签到',

    // ==================== 用户资料 / 邀请码 / 实名 ====================
    'exists_cannot_modify'                 => '已存在不允许修改',
    'bind_failed_steam_bound'              => '绑定失败，此Steam链接已被绑定，如有疑问请联系客服',
    'invite_code_modify_limit'             => '邀请码修改次数已达上限',
    'invite_code_taken'                    => '邀请码已被占用',
    'parent_invite_code_not_exist'         => '上级邀请码不存在',
    'parent_already_bound'                 => '您已绑定上级，不可重复绑定',
    'cannot_mutual_inviter'                => '不可以相互设为邀请方',
    'cannot_use_own_invite_code'           => '不可填写自己的邀请码',
    'nickname_taken'                       => '该用户昵称已被占用',
    'auth_failed_minor_prohibited'         => '认证失败，未成年人禁止使用本网站，请您遵守用户条款',

    // ==================== 其它服务 ====================
    'modify_data_failed'                   => '修改数据失败',

    // ==================== 登录 / 注册扩展 ====================
    'please_enter_valid_account'           => '请输入正确的账号',
    'account_already_exists'               => '账号已存在',
    'account_or_password_error'            => '用户名或密码错误',
    'captcha_invalid'                      => '验证码无效',
    'user_abnormal_contact_service'        => '用户异常，请联系客服！',
    'third_platform_unsupported'           => '暂不支持该第三方登录平台',
    'steam_login_verify_failed'            => 'Steam 登录验证失败，请重新登录',
    'steam_login_replay'                   => 'Steam 登录已失效，请重新登录',

    // ==================== 上传 / 文件 ====================
    'file_info_error'                      => '文件信息错误',
    'check_server_permission'              => '请检查服务器读写权限！',
    'chunk_upload_success'                 => '分片上传成功',
    'file_name_error'                      => '文件名错误',
    'file_rw_error'                        => '文件读写错误',
    'file_exception_reupload'              => '文件异常，请重新上传',
    'upload_success'                       => '上传成功',
    'download_url_required'                => '下载地址不能为空！',
    'write_file_failed'                    => '写入文件失败！',
    'file_max_size'                        => '文件最大支持{:size}',
    'forbidden_file_type'                  => '禁止上传的文件类型',

    // ==================== 邮件 ====================
    'email_subject_captcha'                => '验证码',
    'captcha_expired_now'                  => '当前验证码已过期！',
    'all_emails_exceeded_limit'            => '所有邮箱已发送超过{:times}次',
    'missing_required_info'                => '缺少必要的信息',
    'test_email_subject'                   => '测试邮件',
    'test_email_body'                      => '如果您看到这封邮件，说明测试成功了！',

    // ==================== 操作频率 ====================
    'no_repeat_submit'                     => '禁止多次提交',

    // ==================== 站内通知消息 (sys_message_log) ====================
    // 说明: 写入 aa_sys_message_log 表的所有站内通知文案统一在此维护
    //      - text 列存放中文文案, 由 __($key, $params, null, 'zh') 生成
    //      - text_json 列存放其他语言, 由 __($key, $params, null, 'en'/'ru') 生成
    //      - 有占位符的通过 {:xxx} 替换, 例: notice_recharge_success 使用 {:amount}
    // 对战结果通知 (action=battle, action_url=对战ID)
    'notice_battle_win'                    => '您参加的对战已胜利，点击前往即可查看详情',
    'notice_battle_lose'                   => '您参加的对战惜败，点击前往即可查看详情',
    // 对战超时无人参与自动取消退款通知
    'notice_battle_expire_cancel'          => '您的对战无人参与已取消',
    // 充值到账通知
    'notice_recharge_success'              => '充值成功，您的{:amount}Ⓖ币已到账！',

    // ==================== 短信网关状态 ====================
    'sms_status_success'                   => '短信发送成功',
    'sms_status_param_missing'             => '参数不全',
    'sms_status_server_unsupported'        => '服务器空间不支持,请确认支持curl或者fsocket，联系您的空间商解决或者更换空间！',
    'sms_status_password_error'            => '密码错误',
    'sms_status_account_not_exist'         => '账号不存在',
    'sms_status_balance_insufficient'      => '余额不足',
    'sms_status_account_expired'           => '帐户已过期',
    'sms_status_ip_restricted'             => 'IP地址限制',
    'sms_status_sensitive_content'         => '内容含有敏感词',

    // ==================== 取回订单状态 ====================
    'recovery_status_pending_review'       => '待审核',
    'recovery_status_pending_shipment'     => '待发货',
    'recovery_status_shipping'             => '发货中',
    'recovery_status_completed'            => '订单已完成',
    'recovery_status_cancelled'            => '订单已取消',
    'recovery_status_unknown'              => '状态跑了，请联系客服',

    // ==================== 内部异常消息 ====================
    'request_failed_with_code'             => '请求失败 code:{:code}',

    // ==================== 合约 ====================
    'contract_closed'                      => '合约功能暂未开放',
    'contract_item_count_error'            => '请选择3至10件饰品',
    'contract_item_price_error'            => '饰品单价需在0.3至1000之间',
    'contract_bag_item_invalid'            => '所选饰品不在可合约的背包中',
    'contract_tier_not_exist'              => '档位不存在',
    'contract_target_not_exist'            => '目标饰品不存在',
    'contract_target_amount_out_range'     => '目标金额超出可合约区间',
    'contract_goods_not_exist'             => '暂无可用饰品，请稍后再试',
    'upgrade_hit_rate_out_range'           => '公示概率超出允许范围(1%-80%)',
    'upgrade_cash_amount_error'            => '投入金额不合法',
    'upgrade_invest_empty'                 => '请投入饰品或金额',
    'upgrade_multiple_error'               => '升级倍率不合法',
    'upgrade_bag_item_invalid'             => '所选饰品不在可升级的背包中',
    'upgrade_target_empty'                 => '请选择目标饰品',
    'upgrade_target_not_exist'             => '目标饰品不存在',
    'upgrade_item_exceed'                  => '投入或目标饰品最多可选 {:num} 件',
    'upgrade_log_note'                     => '饰品升级',

    // ==================== 接口错误码(与 app\common\library\Error 常量一致) ====================
    // JK_DONE
    '1' => '请求成功',
    // JK_ERROR
    '0' => '请求失败,请稍后再试',
    // JK_FORM_ERR
    '422' => '请求数据有误',
    // JK_DATA_DUPLICATE
    '11000' => '数据重复异常',
    // JK_FAIL
    '12000' => '请求失败，请稍后再试',
    // JK_DATA_ALREADY_EXIST
    '13000' => '数据已存在',
    // JK_DATA_NOT_EXIST
    '13001' => '数据不存在',
    // JK_DATA_IS_DELETED
    '13002' => '数据已删除',
    // JK_DATA_IS_DISABLE
    '13003' => '数据已禁用',
    // JK_DATA_STATUS_FORBID
    '13004' => '数据状态不允许',
    // JK_DATA_CREATE_FAIL
    '13005' => '数据创建失败',
    // JK_DATA_DELETE_FAIL
    '13006' => '数据删除失败',
    // JK_DATA_UPDATE_FAIL
    '13007' => '数据更新失败',
    // JK_DATA_SELECT_FAIL
    '13013' => '数据查询失败',
    // JK_VALID_NO_UPDATE
    '13008' => '无内容修改',
    // JK_VALID_FAIL
    '13009' => '请求内容验证失败',
    // JK_TOKEN_LOCK_FAIL
    '13010' => '令牌验证失败',
    // JK_MONGO_FAIL
    '13011' => '数据库异常',
    // JK_REDIS_FAIL
    '13012' => '缓存数据库异常',
    // JK_ACTION_UNAUTHORIZED
    '80100401' => '令牌未授权',
    // JK_ACTION_NOT_ALLOW
    '80100403' => '无操作权限',
    // JK_VALIDATION_FAILED
    '80100422' => '参数验证不通过',
    // JK_SYSTEM_MAINTENANCE
    '80100999' => '站点维护中',
    // JK_ADMIN_TOKEN_HAS_UPDATED
    '80100810' => '令牌已更换',
    // JK_CREATE_USER_FAIL
    '80101000' => '账号创建失败',
    // JK_USER_NOT_EXIST
    '80101011' => '账号不存在',
    // JK_USER_PASSWD_ERROR
    '80101013' => '账号或者密码错误',
    // JK_MOBILE_PHONE_NOT_EXIST
    '80101020' => '该手机号码不存在',
    // JK_MOBILE_PHONE_ALREADY_USED
    '80101021' => '该手机号码已被使用',
    // JK_EMAIL_ALREADY_USED
    '80101022' => '该邮箱已被使用',
    // JK_INVITE_CODE_ERROR
    '80101023' => '邀请码错误',
    // JK_INVITE_CODE_USE_COUNT_LIMIT
    '80101024' => '邀请码超过使用限制',
    // JK_INVITE_CODE_REQUIRE
    '80101025' => '邀请码必填',
    // JK_EMAIL_DISABLE_USE
    '80101026' => '该邮箱暂不支持使用',
    // JK_MOBILE_PHONE_DISABLE
    '80101027' => '该手机号暂不支持使用',
    // JK_NICKNAME_ALREADY_USED
    '80101031' => '该用户昵称已被占用',
    // JK_MOBILE_PHONE_NOT_REGISTER
    '80101032' => '该手机号码未注册',
    // JK_VALID_CODE_WRONG
    '80105000' => '验证码错误',
    // JK_VALID_CODE_ALREADY_EXPIRED
    '80105001' => '当前验证码已经失效',
    // JK_VALID_CODE_NOT_EXPIRED
    '80105002' => '上次验证码未过期',
    // JK_VALID_CODE_IS_SENDED
    '80105003' => '上次验证码已发送',
    // JK_NOT_EXITS_MOBILE_PHONE
    '80105004' => '未绑定手机号码',
    // JK_SMS_SEND_FAIL
    '80105021' => '发送短信验证码失败',
    // JK_OPEN_API_RULE_ERROR
    '80105400' => '接口规则配置错误',
    // JK_OPEN_API_FORBID
    '80105401' => '接口禁止访问',
    // JK_OPEN_API_PARAM_ERROR
    '80105402' => '接口参数错误',
    // JK_NOT_ADULT
    '80106000' => '未成年禁止游戏',
    // JK_IDCARD_NO_MATCH
    '80106001' => '身份证姓名不匹配',
    // JK_IDCARD_Format
    '80106002' => '身份证格式不正确',
    // JK_IDCARD_NO_UPDATE
    '80106003' => '身份证已存在，不允许修改',
    // JK_REALNAME_NO_NULL
    '80106004' => '真实姓名不能为空',
    // JK_ERR_BIRTHDAY_FORMAT
    '80106005' => '生日格式错误',
    // JK_CAPTCHA_CODE_ERROR
    '80105005' => '图形码错误',
    // JK_NICKNAME_NOT_SAFE
    '80106008' => '包含特殊字符，请重新输入',
    // JK_USER_ODD
    '80106009' => '账号异常，请联系客服',
    // JK_IDCARD_LIMIT
    '80106010' => '身份证绑定超过上限',
    // JK_REG_LIMIT
    '80106016' => '注册失败，请联系客服',
    // JK_MOBILE_PHONE_IS_DESTROY
    '80106017' => '该手机号已被注销',
    // JK_EMAIL_IS_DESTROY
    '80106018' => '该邮箱已被注销',
    // JK_RATELIMITER
    '429' => '请求过于频繁，请稍后再试',
    // JK_ID_CARD_VALID_LIMIT
    '80106019' => '实名认证次数已达上限',
    // JK_AIRMART_USER_EXIST
    '80106020' => '该账户已绑定，不可重复绑定',
    // JK_USER_DESTROY
    '80106021' => '账号已注销',
    // JK_LOGIN_EXPIRE
    '80106022' => '登录状态已失效',
    // JK_USER_PERMISSION_NOT_ALLOWED
    '80106026' => '系统升级中，请稍后重试',
    // JK_USER_SAFE_PASSWD_ERROR
    '80106028' => '原密码错误',
    // JK_PASS_NOT_SAME
    '80106033' => '两次密码必须一致',
    // JK_ACCOUNT_IS_DESTROY
    '80106034' => '该账号已被注销',
    // JK_ACCOUNT_ALREADY_USED
    '80106035' => '该账号已被使用',
    // JK_VALID_NO_SHOW
    '13112' => '无内容显示',
    // JK_STEAM_URL
    '80106036' => 'steam url已存在不允许修改',
    // JK_STEAM_URL_STATUS
    '80106040' => 'steam url账号异常',
    // JK_STEAM_URL_STATUS_NO_EXITS
    '80106041' => 'steam交易账号不存在',
    // JK_USER_TYPE
    '80106042' => '用户类型不对',
    // JK_BAD_REQUEST
    '80106044' => '非法请求',
];
