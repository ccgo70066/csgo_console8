<?php

return [
    // ==================== console 通用 - 上传与余额 ====================
    'Operation failed'                                                      => 'Falha na operação',
    'Insufficient balance'                                                  => 'Saldo insuficiente',
    'No results were found'                                                 => 'Nenhum resultado encontrado',
    'Upload files cannot exceed 20M'                                        => 'O arquivo enviado não pode ultrapassar 20 MB',
    // ==================== console 通知消息日志（sys_message_log）文案 ====================
    'System gift, Ⓖ Coins amount: +%s (Reason: %s)'                         => 'Brinde do sistema, moedas: +%s (Motivo: %s)',
    'System penalty, Ⓖ Coins amount: -%s (Reason: %s)'                      => 'Penalidade do sistema, moedas: −%s (Motivo: %s)',
    'Your avatar has been approved!'                                        => 'Seu avatar foi aprovado!',
    'Your avatar is not compliant, please upload a new one!'                => 'Seu avatar não passou na revisão, envie um novo!',
    'Deposit successful! Your %s Coins have been credited to your account!' => 'Depósito concluído! %s moedas foram creditadas na sua conta.',
    'The Roll room you are in: %s has drawn the winner!'                    => 'Seu Rolls %s já sorteou o vencedor!',
    // ==================== 通用提示 ====================
    'success'                                                               => 'Sucesso',
    'operation_success'                                                     => 'Operação bem-sucedida',
    'operation_failed'                                                      => 'Falha na operação',
    'illegal_request'                                                       => 'Requisição inválida',
    'illegal_access'                                                        => 'Acesso inválido',
    'no_response'                                                           => 'Sem resposta',
    'param_error'                                                           => 'Erro de parâmetro',
    'invalid_param'                                                         => 'Parâmetro inválido',
    'please_try_again'                                                      => 'Por favor, tente novamente',
    'request_failed_try_later'                                              => 'Requisição falhou, tente novamente mais tarde',
    'frequent_operation_try_later'                                          => 'Operação frequente, tente novamente mais tarde!',
    'server_busy_try_later'                                                 => 'O servidor está ocupado, tente novamente mais tarde',
    'please_login'                                                          => 'Faça login',
    'upload_failed'                                                         => 'Falha ao enviar',
    'get_failed'                                                            => 'Falha ao obter',
    'get_success'                                                           => 'Obtido com sucesso',
    'get_data_success'                                                      => 'Dados obtidos com sucesso',
    'data_not_exist'                                                        => 'Dados inexistente',
    // ==================== 登录注册 / 账号 ====================
    'login_success'                                                         => 'Login bem-sucedido',
    'register_success'                                                      => 'Registro bem-sucedido',
    'logout_success'                                                        => 'Logout bem-sucedido',
    'get_captcha'                                                           => 'Enviar código de verificação',
    'captcha_error'                                                         => 'Código de verificação incorreto',
    'graphic_captcha_error'                                                 => 'Código de verificação gráfico incorreto',
    'user_not_exist'                                                        => 'Usuário inexistente',
    'set_password_success'                                                  => 'Senha definida com sucesso',
    'reset_password_success'                                                => 'Senha redefinida com sucesso',
    'password_error'                                                        => 'Senha incorreta',
    // 已有英文键调用（保持兼容）
    'email_not_register'                                                    => 'E-mail não registrado',
    'error_type'                                                            => 'Erro de tipo',
    // ==================== 邮箱 / 短信验证码 ====================
    'use_valid_email'                                                       => 'Por favor, use um e-mail válido',
    'not_registered_please_register'                                        => 'Você ainda não está registrado, registre-se primeiro',
    'operation_failed_use_other_login'                                      => 'Operação falhou, use outro método de login',
    'captcha_sent_success'                                                  => 'Código de verificação enviado com sucesso!',
    'phone_number_incorrect'                                                => 'Número de telefone incorreto',
    'send_frequently'                                                       => 'Envio muito frequente',
    'send_success'                                                          => 'Enviado com sucesso',
    'send_failed_try_later'                                                 => 'Falha ao enviar, tente novamente mais tarde',
    // ==================== 对战 ====================
    'box_data_format_incorrect'                                             => 'Formato de dados da caixa incorreto',
    'battle_create_failed_contact_service'                                  => 'Falha ao criar a batalha, contate o suporte',
    'max_eight_battles'                                                     => 'Você pode participar ou criar no máximo oito batalhas simultaneamente, tente novamente mais tarde',
    'create_failed_try_later'                                               => 'Falha na criação, tente novamente mais tarde!',
    'selected_box_cannot_battle'                                            => 'A caixa selecionada não pode ser usada em batalhas',
    's_coin_insufficient'                                                   => 'Saldo insuficiente, criação falhou',
    'create_room_success'                                                   => 'Sala criada com sucesso',
    'create_room_failed'                                                    => 'Falha ao criar a sala',
    'copy_room_success'                                                     => 'Sala copiada com sucesso',
    'copy_room_failed'                                                      => 'Falha ao copiar a sala',
    'battle_create_failed_try_later'                                        => 'Falha ao criar a batalha, tente novamente mais tarde',
    'room_too_hot_try_later'                                                => 'A sala está muito concorrida, tente novamente mais tarde',
    'join_battle_success'                                                   => 'Entrada na batalha bem-sucedida',
    'join_battle_failed_try_later'                                          => 'Falha ao entrar na batalha, tente novamente mais tarde!',
    'cancel_success'                                                        => 'Cancelado com sucesso',
    'exit_success'                                                          => 'Logout bem-sucedido',
    'update_status_failed'                                                  => 'Falha ao atualizar o status',
    'create_battle_failed'                                                  => 'Falha ao criar a batalha',
    'already_joined_battle'                                                 => 'Você já participa desta batalha',
    'battle_starting'                                                       => 'A batalha está começando',
    'battle_ended'                                                          => 'A batalha terminou',
    'join_battle_failed'                                                    => 'Falha ao participar da batalha',
    'participants_full'                                                     => 'Todas as vagas de participante estão ocupadas',
    'battle_not_exist'                                                      => 'A batalha não existe',
    'battle_started_cannot_cancel'                                          => 'A batalha já começou, não pode ser cancelada',
    'cancel_failed'                                                         => 'Falha ao cancelar',
    'not_joined_battle'                                                     => 'Você não participa desta batalha',
    'exit_failed_refresh'                                                   => 'Falha ao sair, atualize',
    // ==================== 箱子 / 开箱 ====================
    'The box has already been opened'                                       => 'Já aberto hoje, volte amanhã',
    'Level insufficient, cannot open'                                       => 'Nível insuficiente, não pode abrir',
    'box_expired'                                                           => 'A caixa expirou',
    'box_open_success'                                                      => 'Caixa aberta com sucesso',
    'price_cannot_be_empty'                                                 => 'O preço não pode ficar vazio',
    'exceed_box_open_times'                                                 => 'Você atingiu o limite de aberturas',
    'box_open_failed_try_later'                                             => 'Falha ao abrir a caixa, tente novamente mais tarde',
    'box_removed_choose_other'                                              => 'A caixa foi removida, escolha outra',
    'box_open_limit_rest'                                                   => 'Você atingiu o limite de aberturas. Dê uma pausa e tente mais tarde',
    'box_sold_out'                                                          => 'Esta caixa está esgotada',

    // ==================== 箱子规则提示 ====================
    'box_tip_steam_login'                                                   => 'Faça login com a Steam',
    'box_tip_once_per_account'                                              => 'Uma chance por conta',
    'box_tip_later_cost_coins'                                              => 'As próximas aberturas custam moedas',
    'box_tip_free_opened'                                                   => 'Aberturas gratuitas usadas: %s',
    'box_tip_deposit_days_unlock'                                           => 'Deposite em 3 dias quaisquer dentro de 7 para desbloquear (%s/3 concluído)',
    'box_tip_deposit_weekly_reset'                                          => 'Reinicia toda segunda-feira às 00:00 — 1 chance por semana',
    'box_tip_vip_upgrade'                                                   => 'Você é VIP {:vip} — deposite {:amount} mais para alcançar VIP {:level}',
    'box_tip_vip_reached'                                                   => 'Você é VIP %s — abertura gratuita desbloqueada',
    'box_tip_once_per_level'                                                => 'Uma chance por nível',
    'box_tip_daily_deposit_unlock'                                          => 'Deposite {:amount} hoje para desbloquear — faltam {:diff}',
    'box_tip_daily_reached'                                                 => 'Depósito de hoje de {:amount} atingido — abertura gratuita disponível',
    'box_tip_daily_once'                                                    => '1 chance por dia, reinicia às 00:00 e expira',
    'box_tip_time_deposit_diff'                                             => 'Para desbloquear, deposite {:amount} no total — você ainda precisa depositar {:diff}',
    'box_tip_time_days'                                                     => 'Disponível {:days} dias após o registro — Contagem regressiva: {:time}',
    // ==================== 幸运饰品 ====================
    'balance_insufficient'                                                  => 'Saldo insuficiente',
    'commission_insufficient'                                               => 'Saldo de comissão insuficiente',
    // ==================== 支付 / 充值 / 卡密 ====================
    'discount_code_invalid'                                                 => 'Código de desconto inválido',
    'discount_code_available'                                               => 'Código de desconto válido',
    'exchange_success'                                                      => 'Resgate bem-sucedido',
    'exchange_failed'                                                       => 'Falha no resgate',
    // ==================== ROLL 房 ====================
    'room_not_exist'                                                        => 'A sala não existe',
    'roll_not_started'                                                      => 'A rodada de Rolls ainda não começou',
    'join_roll_room_success'                                                => 'Você entrou na sala de Rolls!',
    'already_joined_room'                                                   => 'Você já entrou nesta sala',
    'join_failed_exchange_amount'                                           => 'Não foi possível participar — resgate mais {:amount} para entrar',
    'join_failed_time_exchange_amount'                                      => 'Não foi possível participar — resgate mais {:amount} entre {:start} e {:end} para entrar',
    'not_meet_participation'                                                => 'Não atende aos requisitos de participação',
    'room_full'                                                             => 'A sala está lotada.',
    'code_input_error_reenter'                                              => 'Senha de acesso incorreta, digite novamente',
    'room_ended'                                                            => 'A rodada de Rolls terminou',
    'room_not_started'                                                      => 'A rodada de Rolls ainda não começou',
    'room_disabled'                                                         => 'A rodada de Rolls está desativada',
    'only_anchor_invite_users'                                              => 'Somente usuários convidados pelo apresentador podem participar',
    'join_roll_failed_try_later'                                            => 'Falha ao entrar no Roll, tente novamente mais tarde',
    // ==================== 任务 ====================
    'cannot_claim_reward_yet'                                               => 'A recompensa ainda não está disponível para resgate~',
    // ==================== 用户信息 / 背包 / 提取 ====================
    'decompose_success'                                                     => 'Desmontado com sucesso',
    'decompose_failed'                                                      => 'Falha ao desmontar',
    'wrong_operation'                                                       => 'Operação incorreta',
    'please_enter_valid_id'                                                 => 'Por favor, insira um número de identificação válido',
    'please_upload_photo'                                                   => 'Por favor, envie uma foto',
    'add_success_wait_review'                                               => 'Enviado para análise',
    'some_items_not_withdrawable'                                           => 'Alguns itens não podem ser retirados',
    'withdraw_failed_bind_steam'                                            => 'Falha ao retirar — configure primeiro sua Trade URL!',
    'withdraw_failed_try_later'                                             => 'Falha ao retirar, tente novamente mais tarde',
    'withdraw_recovery_permission_disabled'                                 => 'Sua conta não tem permissão de retirada',
    'apply_withdraw_success'                                                => 'Itens enviados! Verifique a oferta de troca na Steam e aceite-a em breve.',
    'withdraw_failed'                                                       => 'Falha ao retirar',
    'some_items_not_withdrawing'                                            => 'Alguns itens não estão disponíveis para retirada',
    'withdrawing_cannot_cancel'                                             => 'Retirada em andamento, não pode ser cancelada',
    'info_exception_retry'                                                  => 'Algo deu errado, tente novamente',
    'contains_withdrawing_items'                                            => 'A seleção inclui itens em retirada, selecione novamente',
    'contains_withdrawn_items'                                              => 'A seleção inclui itens já resgatados, selecione novamente',
    'retrieve_need_min_recharge'                                            => 'É necessário depositar pelo menos US$ 10 para retirar itens.',
    'retrieve_gift_partial_success'                                         => 'Skins de presente retiradas! Deposite US$ 10 para desbloquear as demais.',
    'steam_inventory_private'                                               => 'Seu inventário da Steam é privado — defina como público',
    'trade_link_invalid'                                                    => 'Link de troca inválido, atualize-o',
    'bind_steam_link_first'                                                 => 'Vincule primeiro o seu link da Steam',
    // ==================== 礼品卡 ====================
    'please_fill_gift_number'                                               => 'Por favor, preencha o número do presente',
    'gift_card_in_use_retry'                                                => 'Este cartão-presente está em uso, tente novamente mais tarde',
    'please_enter_correct_gift_card'                                        => 'Introduza um número de cartão-presente correto',
    'gift_card_fully_claimed'                                               => 'As recompensas do cartão-presente se esgotaram',
    'gift_card_used'                                                        => 'O cartão-presente já foi utilizado',
    'gift_card_expired'                                                     => 'O cartão-presente expirou',
    'gift_card_not_started'                                                 => 'O cartão-presente ainda não começou',
    'not_anchor_subordinate_gift'                                           => 'Apenas usuários convidados por este streamer podem resgatar este presente',
    'need_exchange_amount'                                                  => 'Resgate {:amount} para participar',
    // ==================== 货币 / 签到 ====================
    'currency_param_error'                                                  => 'Erro de parâmetro de moeda',
    'switch_success'                                                        => 'Alternado com sucesso',
    'already_signed_today'                                                  => 'Já fez check-in hoje',
    // ==================== 用户资料 / 邀请码 / 实名 ====================
    'exists_cannot_modify'                                                  => 'Já existe e não pode ser alterado',
    'bind_failed_steam_bound'                                               => 'Vinculação falhou, este link do Steam já foi vinculado; contate o suporte se houver dúvidas',
    'invite_code_modify_limit'                                              => 'Limite de alterações do código de convite atingido',
    'invite_code_taken'                                                     => 'Código de convite já em uso',
    'parent_invite_code_not_exist'                                          => 'O código de convite superior não existe',
    'parent_already_bound'                                                  => 'Você já vinculou um superior, não é possível vincular novamente',
    'cannot_mutual_inviter'                                                 => 'Não é permitido definir-se mutuamente como convidantes',
    'cannot_use_own_invite_code'                                            => 'Não é permitido usar o próprio código de convite',
    'nickname_taken'                                                        => 'Este apelido já está em uso',
    'auth_failed_minor_prohibited'                                          => 'Falha na verificação; menores são proibidos de usar este site, respeite os termos de uso',
    // ==================== 其它服务 ====================
    'modify_data_failed'                                                    => 'Não foi possível salvar as alterações',
    // ==================== 登录 / 注册扩展 ====================
    'please_enter_valid_account'                                            => 'Insira uma conta correta',
    'account_already_exists'                                                => 'A conta já existe',
    'account_or_password_error'                                             => 'Usuário ou senha incorretos',
    'captcha_invalid'                                                       => 'Código de verificação inválido',
    'user_abnormal_contact_service'                                         => 'Usuário anormal, contate o suporte!',
    'third_platform_unsupported'                                            => 'Plataforma de login de terceiros ainda não suportada',
    'steam_login_verify_failed'                                             => 'Verificação de login do Steam falhou, faça login novamente',
    'steam_login_replay'                                                    => 'O login do Steam expirou, faça login novamente',
    // ==================== 上传 / 文件 ====================
    'file_info_error'                                                       => 'Arquivo inválido',
    'check_server_permission'                                               => 'Verifique as permissões de leitura e gravação do servidor!',
    'chunk_upload_success'                                                  => 'Parte do arquivo enviada com sucesso',
    'file_name_error'                                                       => 'Nome de arquivo inválido',
    'file_rw_error'                                                         => 'Erro de leitura/escrita de arquivo',
    'file_exception_reupload'                                               => 'Algo deu errado com este arquivo, envie novamente',
    'upload_success'                                                        => 'Enviado com sucesso',
    'download_url_required'                                                 => 'O endereço de download não pode ficar vazio!',
    'write_file_failed'                                                     => 'Falha ao gravar o arquivo',
    'file_max_size'                                                         => 'Tamanho máximo do arquivo: {:size}',
    'forbidden_file_type'                                                   => 'Este tipo de arquivo não pode ser enviado',
    // ==================== 邮件 ====================
    'email_subject_captcha'                                                 => 'Código de verificação',
    'captcha_expired_now'                                                   => 'O código de verificação atual expirou!',
    'all_emails_exceeded_limit'                                             => 'Todos os e-mails já enviaram mais de {:times} vezes',
    'missing_required_info'                                                 => 'Informações obrigatórias ausentes',
    'test_email_subject'                                                    => 'E-mail de teste',
    'test_email_body'                                                       => 'Se você vê este e-mail, o teste foi bem-sucedido!',
    // ==================== 操作频率 ====================
    'no_repeat_submit'                                                      => 'Não é permitido enviar várias vezes',
    // ==================== 站内通知消息 (sys_message_log) ====================
    // 说明: 写入 aa_sys_message_log 表的所有站内通知文案统一在此维护
    // - text 列存放中文文案, 由 __($key, $params, null, 'zh') 生成
    // - text_json 列存放其他语言, 由 __($key, $params, null, 'en'/'ru') 生成
    // - 有占位符的通过 {:xxx} 替换, 例: notice_recharge_success 使用 {:amount}
    // 对战结果通知 (action=battle, action_url=对战ID)
    'notice_battle_win'                                                     => 'Você venceu a batalha.',
    'notice_battle_lose'                                                    => 'Você perdeu a batalha por uma diferença mínima.',
    // 对战超时无人参与自动取消退款通知
    'notice_battle_expire_cancel'                                           => 'Sua batalha foi cancelada por falta de participantes',
    // 充值到账通知
    'notice_recharge_success'                                               => 'Depósito concluído! {:amount} moedas foram creditadas na sua conta.',
    // ==================== 短信网关状态 ====================
    'sms_status_success'                                                    => 'SMS enviado com sucesso',
    'sms_status_param_missing'                                              => 'Parâmetros incompletos',
    'sms_status_server_unsupported'                                         => 'SMS não é suportado por este servidor. Ative curl ou fsockets ou contate seu provedor de hospedagem.',
    'sms_status_password_error'                                             => 'Senha incorreta',
    'sms_status_account_not_exist'                                          => 'A conta não existe',
    'sms_status_balance_insufficient'                                       => 'Saldo insuficiente',
    'sms_status_account_expired'                                            => 'A conta expirou',
    'sms_status_ip_restricted'                                              => 'Restrição de endereço IP',
    'sms_status_sensitive_content'                                          => 'O conteúdo contém palavras sensíveis',
    // ==================== 取回订单状态 ====================
    'recovery_status_pending_review'                                        => 'Aguardando revisão',
    'recovery_status_pending_shipment'                                      => 'Aguardando envio',
    'recovery_status_shipping'                                              => 'Em envio',
    'recovery_status_completed'                                             => 'Pedido concluído',
    'recovery_status_cancelled'                                             => 'Pedido cancelado',
    'recovery_status_unknown'                                               => 'Status indisponível, contate o suporte',
    // ==================== 内部异常消息 ====================
    'request_failed_with_code'                                              => 'Requisição falhou code:{:code}',
    // ==================== 合约 ====================
    'contract_closed'                                                       => 'O contrato está indisponível no momento',
    'contract_item_count_error'                                             => 'Selecione de 3 a 10 itens',
    'contract_item_price_error'                                             => 'O preço do item deve estar entre US$ 0,30 e US$ 1.000',
    'contract_bag_item_invalid'                                             => 'Os itens selecionados não estão disponíveis no seu inventário',
    'contract_tier_not_exist'                                               => 'O nível não existe',
    'contract_target_not_exist'                                             => 'O item alvo não existe',
    'contract_target_amount_out_range'                                      => 'O valor alvo está fora do intervalo permitido',
    'contract_goods_not_exist'                                              => 'Nenhum item disponível, tente novamente mais tarde',
    'upgrade_hit_rate_out_range'                                            => 'Probabilidade exibida fora do intervalo permitido (1%–80%)',
    'upgrade_cash_amount_error'                                             => 'Valor de investimento inválido',
    'upgrade_invest_empty'                                                  => 'Insira itens ou um valor',
    'upgrade_multiple_error'                                                => 'Multiplicador inválido',
    'upgrade_bag_item_invalid'                                              => 'O item selecionado não está disponível na mochila',
    'upgrade_target_empty'                                                  => 'Selecione o(s) item(ns) de destino',
    'upgrade_target_not_exist'                                              => 'O item de destino não existe',
    'upgrade_item_exceed'                                                   => 'No máximo {:num} itens permitidos',
    'upgrade_log_note'                                                      => 'Melhoria',

    // ==================== 接口错误码(与 app\common\library\Error 常量一致) ====================
    // JK_DONE
    '1'                                                                     => 'Requisição bem-sucedida',
    // JK_ERROR
    '0'                                                                     => 'Requisição falhou, tente novamente mais tarde',
    // JK_FORM_ERR
    '422'                                                                   => 'Dados da solicitação inválidos',
    // JK_DATA_DUPLICATE
    '11000'                                                                 => 'Estes dados já existem',
    // JK_FAIL
    '12000'                                                                 => 'Requisição falhou, tente novamente mais tarde',
    // JK_DATA_ALREADY_EXIST
    '13000'                                                                 => 'Os dados já existem',
    // JK_DATA_NOT_EXIST
    '13001'                                                                 => 'Dados inexistente',
    // JK_DATA_IS_DELETED
    '13002'                                                                 => 'Dados excluídos',
    // JK_DATA_IS_DISABLE
    '13003'                                                                 => 'Dados desativados',
    // JK_DATA_STATUS_FORBID
    '13004'                                                                 => 'Ação não permitida no status atual',
    // JK_DATA_CREATE_FAIL
    '13005'                                                                 => 'Falha ao criar os dados',
    // JK_DATA_DELETE_FAIL
    '13006'                                                                 => 'Falha ao excluir os dados',
    // JK_DATA_UPDATE_FAIL
    '13007'                                                                 => 'Falha ao atualizar os dados',
    // JK_DATA_SELECT_FAIL
    '13013'                                                                 => 'Falha na consulta de dados',
    // JK_VALID_NO_UPDATE
    '13008'                                                                 => 'Nenhuma alteração foi feita',
    // JK_VALID_FAIL
    '13009'                                                                 => 'Falha na verificação do conteúdo da solicitação',
    // JK_TOKEN_LOCK_FAIL
    '13010'                                                                 => 'Falha na verificação do token',
    // JK_MONGO_FAIL
    '13011'                                                                 => 'Exceção do banco de dados',
    // JK_REDIS_FAIL
    '13012'                                                                 => 'Erro de cache',
    // JK_ACTION_UNAUTHORIZED
    '80100401'                                                              => 'Token não autorizado',
    // JK_ACTION_NOT_ALLOW
    '80100403'                                                              => 'Sem permissão de operação',
    // JK_VALIDATION_FAILED
    '80100422'                                                              => 'Falha na validação de parâmetros',
    // JK_SYSTEM_MAINTENANCE
    '80100999'                                                              => 'Site em manutenção',
    // JK_ADMIN_TOKEN_HAS_UPDATED
    '80100810'                                                              => 'O token da sua sessão foi renovado',
    // JK_CREATE_USER_FAIL
    '80101000'                                                              => 'Falha ao criar a conta',
    // JK_USER_NOT_EXIST
    '80101011'                                                              => 'A conta não existe',
    // JK_USER_PASSWD_ERROR
    '80101013'                                                              => 'Conta ou senha incorretas',
    // JK_MOBILE_PHONE_NOT_EXIST
    '80101020'                                                              => 'Este número de telefone não existe',
    // JK_MOBILE_PHONE_ALREADY_USED
    '80101021'                                                              => 'Este número de telefone já foi utilizado',
    // JK_EMAIL_ALREADY_USED
    '80101022'                                                              => 'Este e-mail já foi utilizado',
    // JK_INVITE_CODE_ERROR
    '80101023'                                                              => 'Código de convite incorreto',
    // JK_INVITE_CODE_USE_COUNT_LIMIT
    '80101024'                                                              => 'Código de convite excedeu o limite de uso',
    // JK_INVITE_CODE_REQUIRE
    '80101025'                                                              => 'O código de convite é obrigatório',
    // JK_EMAIL_DISABLE_USE
    '80101026'                                                              => 'Este e-mail ainda não pode ser usado',
    // JK_MOBILE_PHONE_DISABLE
    '80101027'                                                              => 'Este número de telefone ainda não pode ser usado',
    // JK_NICKNAME_ALREADY_USED
    '80101031'                                                              => 'Este apelido já está em uso',
    // JK_MOBILE_PHONE_NOT_REGISTER
    '80101032'                                                              => 'Este número de telefone não está registrado',
    // JK_VALID_CODE_WRONG
    '80105000'                                                              => 'Código de verificação incorreto',
    // JK_VALID_CODE_ALREADY_EXPIRED
    '80105001'                                                              => 'O código de verificação atual expirou',
    // JK_VALID_CODE_NOT_EXPIRED
    '80105002'                                                              => 'O código de verificação anterior não expirou',
    // JK_VALID_CODE_IS_SENDED
    '80105003'                                                              => 'O código de verificação anterior já foi enviado',
    // JK_NOT_EXITS_MOBILE_PHONE
    '80105004'                                                              => 'Número de telefone não vinculado',
    // JK_SMS_SEND_FAIL
    '80105021'                                                              => 'Falha ao enviar o código SMS',
    // JK_OPEN_API_RULE_ERROR
    '80105400'                                                              => 'Erro na configuração das regras da API',
    // JK_OPEN_API_FORBID
    '80105401'                                                              => 'Acesso à interface proibido',
    // JK_OPEN_API_PARAM_ERROR
    '80105402'                                                              => 'Erro de parâmetro da interface',
    // JK_NOT_ADULT
    '80106000'                                                              => 'Jogos proibidos para menores',
    // JK_IDCARD_NO_MATCH
    '80106001'                                                              => 'O nome não corresponde ao documento',
    // JK_IDCARD_Format
    '80106002'                                                              => 'Formato do número do documento inválido',
    // JK_IDCARD_NO_UPDATE
    '80106003'                                                              => 'Este documento já está registrado e não pode ser alterado',
    // JK_REALNAME_NO_NULL
    '80106004'                                                              => 'O nome verdadeiro não pode ficar vazio',
    // JK_ERR_BIRTHDAY_FORMAT
    '80106005'                                                              => 'Formato de data de nascimento incorreto',
    // JK_CAPTCHA_CODE_ERROR
    '80105005'                                                              => 'Código gráfico incorreto',
    // JK_NICKNAME_NOT_SAFE
    '80106008'                                                              => 'O texto contém caracteres não suportados, digite novamente',
    // JK_USER_ODD
    '80106009'                                                              => 'Conta anormal, contate o suporte',
    // JK_IDCARD_LIMIT
    '80106010'                                                              => 'Este documento está vinculado a contas demais',
    // JK_REG_LIMIT
    '80106016'                                                              => 'Falha no registro, contate o suporte',
    // JK_MOBILE_PHONE_IS_DESTROY
    '80106017'                                                              => 'Este número de telefone foi cancelado',
    // JK_EMAIL_IS_DESTROY
    '80106018'                                                              => 'Este e-mail foi cancelado',
    // JK_RATELIMITER
    '429'                                                                   => 'Requisições muito frequentes, tente novamente mais tarde',
    // JK_ID_CARD_VALID_LIMIT
    '80106019'                                                              => 'Limite de tentativas de verificação atingido',
    // JK_AIRMART_USER_EXIST
    '80106020'                                                              => 'Esta conta já está vinculada, não é possível vincular novamente',
    // JK_USER_DESTROY
    '80106021'                                                              => 'A conta foi cancelada',
    // JK_LOGIN_EXPIRE
    '80106022'                                                              => 'O estado de login expirou',
    // JK_USER_PERMISSION_NOT_ALLOWED
    '80106026'                                                              => 'Atualização do sistema em andamento, tente novamente mais tarde',
    // JK_USER_SAFE_PASSWD_ERROR
    '80106028'                                                              => 'Senha original incorreta',
    // JK_PASS_NOT_SAME
    '80106033'                                                              => 'As duas senhas devem coincidir',
    // JK_ACCOUNT_IS_DESTROY
    '80106034'                                                              => 'Esta conta foi cancelada',
    // JK_ACCOUNT_ALREADY_USED
    '80106035'                                                              => 'Esta conta já foi utilizada',
    // JK_VALID_NO_SHOW
    '13112'                                                                 => 'Nenhum conteúdo a mostrar',
    // JK_STEAM_URL
    '80106036'                                                              => 'Já existe uma URL do Steam definida e ela não pode ser alterada',
    // JK_STEAM_URL_STATUS
    '80106040'                                                              => 'Há um problema com esta conta Steam',
    // JK_STEAM_URL_STATUS_NO_EXITS
    '80106041'                                                              => 'A conta de negociação do Steam não existe',
    // JK_USER_TYPE
    '80106042'                                                              => 'Tipo de usuário incorreto',
    // JK_BAD_REQUEST
    '80106044'                                                              => 'Requisição inválida',
];
