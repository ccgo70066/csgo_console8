<?php

return [
    // ==================== console 通用 - 上传与余额 ====================
    'Operation failed'                                                      => 'Error en la operación',
    'Insufficient balance'                                                  => 'Saldo insuficiente',
    'No results were found'                                                 => 'No se encontraron resultados',
    'Upload files cannot exceed 20M'                                        => 'El archivo subido no puede superar 20 MB',
    // ==================== console 通知消息日志（sys_message_log）文案 ====================
    'System gift, Ⓖ Coins amount: +%s (Reason: %s)'                         => 'Regalo del sistema, monedas: +%s (Motivo: %s)',
    'System penalty, Ⓖ Coins amount: -%s (Reason: %s)'                      => 'Penalización del sistema, monedas: −%s (Motivo: %s)',
    'Your avatar has been approved!'                                        => '¡Tu avatar ha sido aprobado!',
    'Your avatar is not compliant, please upload a new one!'                => '¡Tu avatar no cumple los requisitos, sube uno novo!',
    'Deposit successful! Your %s Coins have been credited to your account!' => '¡Recarga exitosa! Se han acreditado %s monedas en tu cuenta.',
    'The Roll room you are in: %s has drawn the winner!'                    => 'La sala Roll en la que estás: %s ya ha elegido al ganador!',
    // ==================== 通用提示 ====================
    'success'                                                               => 'Éxito',
    'operation_success'                                                     => 'Operación exitosa',
    'operation_failed'                                                      => 'Error en la operación',
    'illegal_request'                                                       => 'Solicitud no válida',
    'illegal_access'                                                        => 'Acceso no válido',
    'no_response'                                                           => 'Sin respuesta',
    'param_error'                                                           => 'Error de parámetro',
    'invalid_param'                                                         => 'Parámetro no válido',
    'please_try_again'                                                      => 'Inténtelo de nuevo',
    'request_failed_try_later'                                              => 'La solicitud falló, inténtelo más tarde',
    'frequent_operation_try_later'                                          => 'Operación demasiado frecuente, inténtelo más tarde!',
    'server_busy_try_later'                                                 => 'El servidor está ocupado, inténtelo más tarde',
    'please_login'                                                          => 'Inicie sesión',
    'upload_failed'                                                         => 'Error al subir',
    'get_failed'                                                            => 'Error al obtener',
    'get_success'                                                           => 'Obtenido con éxito',
    'get_data_success'                                                      => 'Datos obtenidos con éxito',
    'data_not_exist'                                                        => 'Los datos no existen',
    // ==================== 登录注册 / 账号 ====================
    'login_success'                                                         => 'Inicio de sesión exitoso',
    'register_success'                                                      => 'Registro exitoso',
    'logout_success'                                                        => 'Cierre de sesión exitoso',
    'get_captcha'                                                           => 'Obtener código de verificación',
    'captcha_error'                                                         => 'Código de verificación incorrecto',
    'graphic_captcha_error'                                                 => 'Código de verificación gráfico incorrecto',
    'user_not_exist'                                                        => 'El usuario no existe',
    'set_password_success'                                                  => 'Contraseña establecida con éxito',
    'reset_password_success'                                                => 'Contraseña restablecida con éxito',
    'password_error'                                                        => 'Contraseña incorrecta',
    // 已有英文键调用（保持兼容）
    'email_not_register'                                                    => 'El correo no está registrado',
    'error_type'                                                            => 'Error de tipo',
    // ==================== 邮箱 / 短信验证码 ====================
    'use_valid_email'                                                       => 'Utilice un correo electrónico válido',
    'not_registered_please_register'                                        => 'Aún no está registrado, regístrese primero',
    'operation_failed_use_other_login'                                      => 'Operación fallida, use otro método de inicio de sesión',
    'captcha_sent_success'                                                  => '¡Código de verificación enviado con éxito!',
    'phone_number_incorrect'                                                => 'Número de teléfono incorrecto',
    'send_frequently'                                                       => 'Envío demasiado frecuente',
    'send_success'                                                          => 'Enviado con éxito',
    'send_failed_try_later'                                                 => 'Error al enviar, inténtelo más tarde',
    // ==================== 对战 ====================
    'box_data_format_incorrect'                                             => 'Formato de datos de la caja incorrecto',
    'battle_create_failed_contact_service'                                  => 'Error al crear la batalla, contacte al soporte',
    'max_eight_battles'                                                     => 'Puede participar o crear un máximo de ocho batallas a la vez, inténtelo más tarde',
    'create_failed_try_later'                                               => '¡Error al crear, inténtelo más tarde!',
    'selected_box_cannot_battle'                                            => 'La caja seleccionada no se puede usar en batallas',
    's_coin_insufficient'                                                   => 'Saldo insuficiente, creación fallida',
    'create_room_success'                                                   => 'Sala creada con éxito',
    'create_room_failed'                                                    => 'Error al crear la sala',
    'copy_room_success'                                                     => 'Sala copiada con éxito',
    'copy_room_failed'                                                      => 'Error al copiar la sala',
    'battle_create_failed_try_later'                                        => 'Error al crear la batalla, inténtelo más tarde',
    'room_too_hot_try_later'                                                => 'La sala está muy concurrida, inténtelo más tarde',
    'join_battle_success'                                                   => 'Se unió a la batalla con éxito',
    'join_battle_failed_try_later'                                          => '¡Error al unirse a la batalla, inténtelo más tarde!',
    'cancel_success'                                                        => 'Cancelado con éxito',
    'exit_success'                                                          => 'Cierre de sesión exitoso',
    'update_status_failed'                                                  => 'Error al actualizar el estado',
    'create_battle_failed'                                                  => 'Error al crear la batalla',
    'already_joined_battle'                                                 => 'Ya participas en esta batalla',
    'battle_starting'                                                       => 'La batalla está comenzando',
    'battle_ended'                                                          => 'La batalla ha terminado',
    'join_battle_failed'                                                    => 'Error al participar en la batalla',
    'participants_full'                                                     => 'No quedan plazas de participante',
    'battle_not_exist'                                                      => 'La batalla no existe',
    'battle_started_cannot_cancel'                                          => 'La batalla ya comenzó, no se puede cancelar',
    'cancel_failed'                                                         => 'Error al cancelar',
    'not_joined_battle'                                                     => 'No participas en esta batalla',
    'exit_failed_refresh'                                                   => 'Error al salir, actualice',
    // ==================== 箱子 / 开箱 ====================
    'The box has already been opened'                                       => 'Ya abierto hoy, vuelve mañana',
    'Level insufficient, cannot open'                                       => 'Nivel insuficiente, no se puede abrir',
    'box_expired'                                                           => 'La caja ha expirado',
    'box_open_success'                                                      => 'Caja abierta con éxito',
    'price_cannot_be_empty'                                                 => 'El precio no puede estar vacío',
    'exceed_box_open_times'                                                 => 'Superado el número de aperturas',
    'box_open_failed_try_later'                                             => 'Error al abrir la caja, inténtelo más tarde',
    'box_removed_choose_other'                                              => 'La caja fue retirada, elija otra',
    'box_open_limit_rest'                                                   => 'Has alcanzado el límite de aperturas, tómate un descanso',
    'box_sold_out'                                                          => 'Esta caja está agotada',

    // ==================== 箱子规则提示 ====================
    'box_tip_steam_login'                                                   => 'Inicia sesión con Steam',
    'box_tip_once_per_account'                                              => 'Una oportunidad por cuenta',
    'box_tip_later_cost_coins'                                              => 'Las siguientes aperturas cuestan monedas',
    'box_tip_free_opened'                                                   => 'Aperturas gratuitas usadas: %s',
    'box_tip_deposit_days_unlock'                                           => 'Deposita en 3 días cualquiera dentro de 7 para desbloquear (%s/3 hecho)',
    'box_tip_deposit_weekly_reset'                                          => 'Se reinicia cada lunes a las 00:00 — 1 oportunidad por semana',
    'box_tip_vip_upgrade'                                                   => 'Eres VIP {:vip} — deposita {:amount} más para alcanzar VIP {:level}',
    'box_tip_vip_reached'                                                   => 'Eres VIP %s — apertura gratuita desbloqueada',
    'box_tip_once_per_level'                                                => 'Una oportunidad por nivel',
    'box_tip_daily_deposit_unlock'                                          => 'Deposita {:amount} hoy para desbloquear — faltan {:diff}',
    'box_tip_daily_reached'                                                 => 'Depósito de hoy de {:amount} cumplido — apertura gratuita disponible',
    'box_tip_daily_once'                                                    => '1 oportunidad por día, se reinicia a las 00:00 y expira',
    'box_tip_time_deposit_diff'                                             => 'Para desbloquear, deposita {:amount} en total — aún necesitas depositar {:diff}',
    'box_tip_time_days'                                                     => 'Disponible {:days} días después del registro — Cuenta atrás: {:time}',
    // ==================== 幸运饰品 ====================
    'balance_insufficient'                                                  => 'Saldo insuficiente',
    'commission_insufficient'                                               => 'Saldo de comisión insuficiente',
    // ==================== 支付 / 充值 / 卡密 ====================
    'discount_code_invalid'                                                 => 'Código de descuento no válido',
    'discount_code_available'                                               => 'Código de descuento válido',
    'exchange_success'                                                      => 'Canje exitoso',
    'exchange_failed'                                                       => 'Canje fallido',
    // ==================== ROLL 房 ====================
    'room_not_exist'                                                        => 'La sala no existe',
    'roll_not_started'                                                      => 'La ronda de Rolls aún no ha comenzado',
    'join_roll_room_success'                                                => '¡Has entrado en la sala de Rolls!',
    'already_joined_room'                                                   => 'Ya te uniste a esta sala',
    'join_failed_exchange_amount'                                           => 'Error al participar, canjea {:amount} nuevamente para participar',
    'join_failed_time_exchange_amount'                                      => 'Error al participar, canjea {:amount} nuevamente en el horario {:start}-{:end} para participar',
    'not_meet_participation'                                                => 'No cumple los requisitos de participación',
    'room_full'                                                             => 'La sala está llena.',
    'code_input_error_reenter'                                              => 'Contraseña de acceso incorrecta, vuelva a introducir',
    'room_ended'                                                            => 'La ronda de Rolls ha finalizado',
    'room_not_started'                                                      => 'La ronda de Rolls no ha comenzado',
    'room_disabled'                                                         => 'La ronda de Rolls está desactivada',
    'only_anchor_invite_users'                                              => 'Solo pueden participar los usuarios invitados por el presentador',
    'join_roll_failed_try_later'                                            => 'Error al unirse al Roll, inténtelo más tarde',
    // ==================== 任务 ====================
    'cannot_claim_reward_yet'                                               => 'Aún no se puede reclamar la recompensa~',
    // ==================== 用户信息 / 背包 / 提取 ====================
    'decompose_success'                                                     => 'Desmontado con éxito',
    'decompose_failed'                                                      => 'Error al desmontar',
    'wrong_operation'                                                       => 'Operación incorrecta',
    'please_enter_valid_id'                                                 => 'Introduzca un número de identificación válido',
    'please_upload_photo'                                                   => 'Por favor, suba una foto',
    'add_success_wait_review'                                               => 'Añadido con éxito, espere la revisión',
    'some_items_not_withdrawable'                                           => 'Algunos artículos no se pueden retirar',
    'withdraw_failed_bind_steam'                                            => 'Error al retirar: primero configura tu Trade URL',
    'withdraw_failed_try_later'                                             => 'Error al retirar, inténtalo más tarde',
    'withdraw_recovery_permission_disabled'                                 => 'Tu cuenta no tiene permiso de retiro',
    'apply_withdraw_success'                                                => '¡Artículos enviados! Revisa la oferta de intercambio en Steam y acéptala cuanto antes.',
    'withdraw_failed'                                                       => 'Error al retirar',
    'some_items_not_withdrawing'                                            => 'Algunos artículos no están disponibles para retirar',
    'withdrawing_cannot_cancel'                                             => 'Retirada en curso, no se puede cancelar',
    'info_exception_retry'                                                  => 'Información anómala, inténtelo de nuevo',
    'contains_withdrawing_items'                                            => 'La selección incluye artículos en retirada, vuelve a seleccionar',
    'contains_withdrawn_items'                                              => 'La selección incluye artículos ya retirados, vuelve a seleccionar',
    'retrieve_need_min_recharge'                                            => 'Debes depositar al menos 10 US$ para poder retirar artículos.',
    'retrieve_gift_partial_success'                                         => 'Skins de regalo retiradas. Deposita 10 US$ para desbloquear las demás.',
    'steam_inventory_private'                                               => 'Tu inventario de Steam es privado — configúralo como público',
    'trade_link_invalid'                                                    => 'Enlace de intercambio no válido, actualízalo',
    'bind_steam_link_first'                                                 => 'Vincula primero tu enlace de Steam',
    // ==================== 礼品卡 ====================
    'please_fill_gift_number'                                               => 'Introduzca el número de regalo',
    'gift_card_in_use_retry'                                                => 'Esta tarjeta de regalo está en uso, inténtelo más tarde',
    'please_enter_correct_gift_card'                                        => 'Introduzca un número de tarjeta de regalo correcto',
    'gift_card_fully_claimed'                                               => 'Se han agotado las recompensas de la tarjeta de regalo',
    'gift_card_used'                                                        => 'La tarjeta de regalo ya ha sido utilizada',
    'gift_card_expired'                                                     => 'La tarjeta de regalo ha expirado',
    'gift_card_not_started'                                                 => 'La tarjeta de regalo aún no está activa',
    'not_anchor_subordinate_gift'                                           => 'Aún no es subordinado del presentador, no puede recibir este regalo',
    'need_exchange_amount'                                                  => 'Se requiere canjear {:amount}',
    // ==================== 货币 / 签到 ====================
    'currency_param_error'                                                  => 'Error de parámetro de moneda',
    'switch_success'                                                        => 'Cambiado con éxito',
    'already_signed_today'                                                  => 'Ya has iniciado sesión hoy',
    // ==================== 用户资料 / 邀请码 / 实名 ====================
    'exists_cannot_modify'                                                  => 'Ya existe, no se permite modificar',
    'bind_failed_steam_bound'                                               => 'Vinculación fallida, este enlace de Steam ya está vinculado; contacte al soporte si tiene dudas',
    'invite_code_modify_limit'                                              => 'Límite de modificaciones del código de invitación alcanzado',
    'invite_code_taken'                                                     => 'Código de invitación ya en uso',
    'parent_invite_code_not_exist'                                          => 'El código de invitación superior no existe',
    'parent_already_bound'                                                  => 'Ya ha vinculado un superior, no se puede vincular de nuevo',
    'cannot_mutual_inviter'                                                 => 'No se permite establecerse mutuamente como invitadores',
    'cannot_use_own_invite_code'                                            => 'No se permite usar el propio código de invitación',
    'nickname_taken'                                                        => 'Este apodo ya está en uso',
    'auth_failed_minor_prohibited'                                          => 'Verificación fallida; los menores de edad tienen prohibido usar este sitio, respete los términos de uso',
    // ==================== 其它服务 ====================
    'modify_data_failed'                                                    => 'Error al modificar los datos',
    // ==================== 登录 / 注册扩展 ====================
    'please_enter_valid_account'                                            => 'Introduzca una cuenta correcta',
    'account_already_exists'                                                => 'La cuenta ya existe',
    'account_or_password_error'                                             => 'Usuario o contraseña incorrectos',
    'captcha_invalid'                                                       => 'Código de verificación no válido',
    'user_abnormal_contact_service'                                         => 'Usuario anómalo, contacte al soporte!',
    'third_platform_unsupported'                                            => 'Plataforma de inicio de sesión de terceros aún no compatible',
    'steam_login_verify_failed'                                             => 'La verificación de inicio de sesión de Steam falló, vuelva a iniciar sesión',
    'steam_login_replay'                                                    => 'El inicio de sesión de Steam ha expirado, vuelva a iniciar sesión',
    // ==================== 上传 / 文件 ====================
    'file_info_error'                                                       => 'Error de información del archivo',
    'check_server_permission'                                               => '¡Verifique los permisos de lectura y escritura del servidor!',
    'chunk_upload_success'                                                  => 'Parte del archivo subida con éxito',
    'file_name_error'                                                       => 'Error de nombre de archivo',
    'file_rw_error'                                                         => 'Error de lectura/escritura de archivo',
    'file_exception_reupload'                                               => 'Archivo anómalo, súbalo de nuevo',
    'upload_success'                                                        => 'Subido con éxito',
    'download_url_required'                                                 => '¡La dirección de descarga no puede estar vacía!',
    'write_file_failed'                                                     => 'Error al escribir el archivo',
    'file_max_size'                                                         => 'Archivo de hasta {:size}',
    'forbidden_file_type'                                                   => 'Tipo de archivo prohibido para subir',
    // ==================== 邮件 ====================
    'email_subject_captcha'                                                 => 'Código de verificación',
    'captcha_expired_now'                                                   => '¡El código de verificación actual ha expirado!',
    'all_emails_exceeded_limit'                                             => 'Todos los correos ya han enviado más de {:times} veces',
    'missing_required_info'                                                 => 'Falta información obligatoria',
    'test_email_subject'                                                    => 'Correo de prueba',
    'test_email_body'                                                       => 'Si ve este correo, la prueba fue exitosa!',
    // ==================== 操作频率 ====================
    'no_repeat_submit'                                                      => 'No se permite enviar varias veces',
    // ==================== 站内通知消息 (sys_message_log) ====================
    // 说明: 写入 aa_sys_message_log 表的所有站内通知文案统一在此维护
    // - text 列存放中文文案, 由 __($key, $params, null, 'zh') 生成
    // - text_json 列存放其他语言, 由 __($key, $params, null, 'en'/'ru') 生成
    // - 有占位符的通过 {:xxx} 替换, 例: notice_recharge_success 使用 {:amount}
    // 对战结果通知 (action=battle, action_url=对战ID)
    'notice_battle_win'                                                     => 'La batalla en la que participaste ganó, haz clic para ver los detalles',
    'notice_battle_lose'                                                    => 'Tu batalla perdió por poco, haz clic para ver los detalles',
    // 对战超时无人参与自动取消退款通知
    'notice_battle_expire_cancel'                                           => 'Tu batalla se canceló por falta de participantes',
    // 充值到账通知
    'notice_recharge_success'                                               => '¡Recarga exitosa! Se han acreditado {:amount} monedas en tu cuenta.',
    // ==================== 短信网关状态 ====================
    'sms_status_success'                                                    => 'SMS enviado con éxito',
    'sms_status_param_missing'                                              => 'Parámetros incompletos',
    'sms_status_server_unsupported'                                         => 'El espacio del servidor no es compatible, confirme que admita curl o fsocket, contacte a su proveedor o cambie de espacio!',
    'sms_status_password_error'                                             => 'Contraseña incorrecta',
    'sms_status_account_not_exist'                                          => 'La cuenta no existe',
    'sms_status_balance_insufficient'                                       => 'Saldo insuficiente',
    'sms_status_account_expired'                                            => 'La cuenta ha expirado',
    'sms_status_ip_restricted'                                              => 'Restricción de dirección IP',
    'sms_status_sensitive_content'                                          => 'El contenido contiene palabras sensibles',
    // ==================== 取回订单状态 ====================
    'recovery_status_pending_review'                                        => 'Pendiente de revisión',
    'recovery_status_pending_shipment'                                      => 'Pendiente de envío',
    'recovery_status_shipping'                                              => 'En envío',
    'recovery_status_completed'                                             => 'Pedido completado',
    'recovery_status_cancelled'                                             => 'Pedido cancelado',
    'recovery_status_unknown'                                               => 'El estado es anómalo, contacte al soporte',
    // ==================== 内部异常消息 ====================
    'request_failed_with_code'                                              => 'Solicitud fallida code:{:code}',
    // ==================== 合约 ====================
    'contract_closed'                                                       => 'El contrato no está disponible temporalmente',
    'contract_item_count_error'                                             => 'Selecciona de 3 a 10 artículos',
    'contract_item_price_error'                                             => 'El precio del artículo debe estar entre 0,3 y 1000',
    'contract_bag_item_invalid'                                             => 'Los artículos seleccionados no están en tu inventario',
    'contract_tier_not_exist'                                               => 'El nivel no existe',
    'contract_target_not_exist'                                             => 'El artículo objetivo no existe',
    'contract_target_amount_out_range'                                      => 'El importe objetivo está fuera del rango permitido',
    'contract_goods_not_exist'                                              => 'No hay artículos disponibles, inténtalo más tarde',
    'upgrade_hit_rate_out_range'                                            => 'La probabilidad mostrada está fuera del rango permitido (1%-80%)',
    'upgrade_cash_amount_error'                                             => 'Importe de inversión no válido',
    'upgrade_invest_empty'                                                  => 'Introduce artículos o un importe',
    'upgrade_multiple_error'                                                => 'Multiplicador no válido',
    'upgrade_bag_item_invalid'                                              => 'El artículo seleccionado no está disponible en la mochila',
    'upgrade_target_empty'                                                  => 'Selecciona el artículo o los artículos de destino',
    'upgrade_target_not_exist'                                              => 'El artículo de destino no existe',
    'upgrade_item_exceed'                                                   => 'Se admiten como máximo {:num} artículos',
    'upgrade_log_note'                                                      => 'Mejora',

    // ==================== 接口错误码(与 app\common\library\Error 常量一致) ====================
    // JK_DONE
    '1'                                                                     => 'Solicitud exitosa',
    // JK_ERROR
    '0'                                                                     => 'Solicitud fallida, inténtelo más tarde',
    // JK_FORM_ERR
    '422'                                                                   => 'Datos de la solicitud incorrectos',
    // JK_DATA_DUPLICATE
    '11000'                                                                 => 'Excepción de datos duplicados',
    // JK_FAIL
    '12000'                                                                 => 'La solicitud falló, inténtelo más tarde',
    // JK_DATA_ALREADY_EXIST
    '13000'                                                                 => 'Los datos ya existen',
    // JK_DATA_NOT_EXIST
    '13001'                                                                 => 'Los datos no existen',
    // JK_DATA_IS_DELETED
    '13002'                                                                 => 'Datos eliminados',
    // JK_DATA_IS_DISABLE
    '13003'                                                                 => 'Datos deshabilitados',
    // JK_DATA_STATUS_FORBID
    '13004'                                                                 => 'Estado de datos no permitido',
    // JK_DATA_CREATE_FAIL
    '13005'                                                                 => 'Error al crear los datos',
    // JK_DATA_DELETE_FAIL
    '13006'                                                                 => 'Error al eliminar los datos',
    // JK_DATA_UPDATE_FAIL
    '13007'                                                                 => 'Error al actualizar los datos',
    // JK_DATA_SELECT_FAIL
    '13013'                                                                 => 'Error al consultar los datos',
    // JK_VALID_NO_UPDATE
    '13008'                                                                 => 'Sin cambios de contenido',
    // JK_VALID_FAIL
    '13009'                                                                 => 'Error al verificar el contenido de la solicitud',
    // JK_TOKEN_LOCK_FAIL
    '13010'                                                                 => 'Error al verificar el token',
    // JK_MONGO_FAIL
    '13011'                                                                 => 'Excepción de la base de datos',
    // JK_REDIS_FAIL
    '13012'                                                                 => 'Excepción de la base de datos de caché',
    // JK_ACTION_UNAUTHORIZED
    '80100401'                                                              => 'Token no autorizado',
    // JK_ACTION_NOT_ALLOW
    '80100403'                                                              => 'Sin permiso de operación',
    // JK_VALIDATION_FAILED
    '80100422'                                                              => 'Validación de parámetros fallida',
    // JK_SYSTEM_MAINTENANCE
    '80100999'                                                              => 'Sitio en mantenimiento',
    // JK_ADMIN_TOKEN_HAS_UPDATED
    '80100810'                                                              => 'Token cambiado',
    // JK_CREATE_USER_FAIL
    '80101000'                                                              => 'Error al crear la cuenta',
    // JK_USER_NOT_EXIST
    '80101011'                                                              => 'La cuenta no existe',
    // JK_USER_PASSWD_ERROR
    '80101013'                                                              => 'Cuenta o contraseña incorrectas',
    // JK_MOBILE_PHONE_NOT_EXIST
    '80101020'                                                              => 'Este número de teléfono no existe',
    // JK_MOBILE_PHONE_ALREADY_USED
    '80101021'                                                              => 'Este número de teléfono ya ha sido utilizado',
    // JK_EMAIL_ALREADY_USED
    '80101022'                                                              => 'Este correo ya ha sido utilizado',
    // JK_INVITE_CODE_ERROR
    '80101023'                                                              => 'Código de invitación incorrecto',
    // JK_INVITE_CODE_USE_COUNT_LIMIT
    '80101024'                                                              => 'El código de invitación superó el límite de uso',
    // JK_INVITE_CODE_REQUIRE
    '80101025'                                                              => 'El código de invitación es obligatorio',
    // JK_EMAIL_DISABLE_USE
    '80101026'                                                              => 'Este correo aún no se puede utilizar',
    // JK_MOBILE_PHONE_DISABLE
    '80101027'                                                              => 'Este número de teléfono aún no se puede utilizar',
    // JK_NICKNAME_ALREADY_USED
    '80101031'                                                              => 'Este apodo ya está en uso',
    // JK_MOBILE_PHONE_NOT_REGISTER
    '80101032'                                                              => 'Este número de teléfono no está registrado',
    // JK_VALID_CODE_WRONG
    '80105000'                                                              => 'Código de verificación incorrecto',
    // JK_VALID_CODE_ALREADY_EXPIRED
    '80105001'                                                              => 'El código de verificación actual ha expirado',
    // JK_VALID_CODE_NOT_EXPIRED
    '80105002'                                                              => 'El código de verificación anterior no ha expirado',
    // JK_VALID_CODE_IS_SENDED
    '80105003'                                                              => 'El código de verificación anterior ya ha sido enviado',
    // JK_NOT_EXITS_MOBILE_PHONE
    '80105004'                                                              => 'Número de teléfono no vinculado',
    // JK_SMS_SEND_FAIL
    '80105021'                                                              => 'Error al enviar el código SMS',
    // JK_OPEN_API_RULE_ERROR
    '80105400'                                                              => 'Error en la configuración de reglas de la interfaz',
    // JK_OPEN_API_FORBID
    '80105401'                                                              => 'Acceso a la interfaz prohibido',
    // JK_OPEN_API_PARAM_ERROR
    '80105402'                                                              => 'Error de parámetro de la interfaz',
    // JK_NOT_ADULT
    '80106000'                                                              => 'Juegos prohibidos para menores',
    // JK_IDCARD_NO_MATCH
    '80106001'                                                              => 'El nombre del documento no coincide',
    // JK_IDCARD_Format
    '80106002'                                                              => 'Formato del documento incorrecto',
    // JK_IDCARD_NO_UPDATE
    '80106003'                                                              => 'El documento ya existe, no se permite modificar',
    // JK_REALNAME_NO_NULL
    '80106004'                                                              => 'El nombre real no puede estar vacío',
    // JK_ERR_BIRTHDAY_FORMAT
    '80106005'                                                              => 'Formato de fecha de nacimiento incorrecto',
    // JK_CAPTCHA_CODE_ERROR
    '80105005'                                                              => 'Código gráfico incorrecto',
    // JK_NICKNAME_NOT_SAFE
    '80106008'                                                              => 'Contiene caracteres especiales, vuelva a introducir',
    // JK_USER_ODD
    '80106009'                                                              => 'Cuenta anómala, contacte al soporte',
    // JK_IDCARD_LIMIT
    '80106010'                                                              => 'La vinculación de documentos superó el límite',
    // JK_REG_LIMIT
    '80106016'                                                              => 'Error de registro, contacte al soporte',
    // JK_MOBILE_PHONE_IS_DESTROY
    '80106017'                                                              => 'Este número de teléfono ha sido cancelado',
    // JK_EMAIL_IS_DESTROY
    '80106018'                                                              => 'Este correo ha sido cancelado',
    // JK_RATELIMITER
    '429'                                                                   => 'Demasiadas solicitudes, inténtelo más tarde',
    // JK_ID_CARD_VALID_LIMIT
    '80106019'                                                              => 'Límite de verificaciones de identidad real alcanzado',
    // JK_AIRMART_USER_EXIST
    '80106020'                                                              => 'Esta cuenta ya está vinculada, no se puede vincular de nuevo',
    // JK_USER_DESTROY
    '80106021'                                                              => 'La cuenta ha sido cancelada',
    // JK_LOGIN_EXPIRE
    '80106022'                                                              => 'El estado de sesión ha expirado',
    // JK_USER_PERMISSION_NOT_ALLOWED
    '80106026'                                                              => 'Actualización del sistema en curso, inténtelo más tarde',
    // JK_USER_SAFE_PASSWD_ERROR
    '80106028'                                                              => 'Contraseña original incorrecta',
    // JK_PASS_NOT_SAME
    '80106033'                                                              => 'Las dos contraseñas deben coincidir',
    // JK_ACCOUNT_IS_DESTROY
    '80106034'                                                              => 'Esta cuenta ha sido cancelada',
    // JK_ACCOUNT_ALREADY_USED
    '80106035'                                                              => 'Esta cuenta ya ha sido utilizada',
    // JK_VALID_NO_SHOW
    '13112'                                                                 => 'Sin contenido para mostrar',
    // JK_STEAM_URL
    '80106036'                                                              => 'La URL de Steam ya existe, no se permite modificar',
    // JK_STEAM_URL_STATUS
    '80106040'                                                              => 'Cuenta de la URL de Steam anómala',
    // JK_STEAM_URL_STATUS_NO_EXITS
    '80106041'                                                              => 'La cuenta de comercio de Steam no existe',
    // JK_USER_TYPE
    '80106042'                                                              => 'Tipo de usuario incorrecto',
    // JK_BAD_REQUEST
    '80106044'                                                              => 'Solicitud no válida',
];
