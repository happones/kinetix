<?php

declare(strict_types=1);

/*
 * The texts that name the team, with its word left out, for
 * `kinetix.translations.terms`. The default word gives back the shipped text
 * (KinetixWordingTest).
 * `[deste|desta]`: masculine | feminine.
 */
return [
    'default' => ['one' => 'equipe', 'many' => 'equipes', 'gender' => 'f'],

    'presets' => [
        'organization' => ['one' => 'organização', 'many' => 'organizações', 'gender' => 'f'],
        'company'      => ['one' => 'empresa', 'many' => 'empresas', 'gender' => 'f'],
        'business'     => ['one' => 'negócio', 'many' => 'negócios', 'gender' => 'm'],
        'workspace'    => ['one' => 'espaço de trabalho', 'many' => 'espaços de trabalho', 'gender' => 'm'],
    ],

    // The tenant.
    'team' => [
        'billing_manage_forbidden'                => 'Você não pode alterar a cobrança [deste|desta] {one}.',
        'billing_cancel_confirm_description'      => 'Ela continua ativa até o fim do período já pago; depois [o|a] {one} passa para o plano gratuito.',
        'billing_switch_free_confirm_description' => 'Sua assinatura atual é cancelada e [o|a] {one} passa para o plano :plan, com os limites dele.',
        'announcements_empty_hint_team'           => 'Publique seu primeiro aviso — as pessoas [deste|desta] {one} vão vê-lo.',
        'announcements_global_readonly'           => 'Da plataforma — edite fora de [um|uma] {one}',
        'role_global_hint'                        => 'Esta função aplica-se a [todos os|todas as] {many}; somente um superadministrador pode modificá-la.',
        'role_global_create_label'                => 'Função global ([todos os|todas as] {many})',
        'role_global_create_hint'                 => 'Visível em [todos os|todas as] {many}. Somente superadministradores poderão modificá-la depois.',
        'member_reserved_roles'                   => '{roles} é reservado ao proprietário [do|da] {one} e não pode ser atribuído a membros.',
        'members_already_member'                  => 'Esta pessoa já é membro [deste|desta] {one}.',
        'no_team_title'                           => 'Você ainda não faz parte de [nenhum|nenhuma] {one}',
        'no_team_intro'                           => ':account não está em [nenhum|nenhuma] {one}.',
        'no_team_ask'                             => 'Peça a um administrador [do seu|da sua] {one} para convidar você.',
        'no_team_create'                          => 'Criar [meu|minha] {one}',
        'teams_switch'                            => 'Trocar de {one}',
        'teams_select'                            => 'Selecione [um|uma] {one}',
        'teams_new'                               => '[Novo|Nova] {one}',
        'permissions_role_in_use'                 => 'A função :role ainda está atribuída a :count membro(s) [deste|desta] {one}. Reatribua-os antes de excluí-la.',
        'channel_agents_empty'                    => 'Não há membros [do|da] {one} para escolher.',
        'teams_search'                            => 'Pesquisar {many}',
        'teams_search_empty'                      => '[Nenhum|Nenhuma] {one} [encontrado|encontrada].',
        'teams_showing'                           => 'Mostrando :shown de :total {many}',
        'notification_routing_eligible_hint'      => 'Alcança todos os membros [do|da] {one} que têm a permissão exigida por esta notificação, verificada no envio.',
        'notification_routing_groups_description' => 'Conjuntos de membros [do|da] {one} para os quais notificações podem ser roteadas.',
    ],

    // The people who answer the conversations.
    'staff' => [
        'inbox_note_placeholder'          => 'Escreva uma nota para [o seu|a sua] {one}…',
        'inbox_note_hint'                 => 'Só [o seu|a sua] {one} vê as notas.',
        'flows_description'               => 'Bots que atendem suas linhas sozinhos e passam as conversas para [seu|sua] {one} quando necessário.',
        'flow_node_handoff'               => 'Passar para [o|a] {one}',
        'flow_field_note'                 => 'Nota para [o|a] {one}',
        'flow_sim_handoff'                => 'Passado para [o|a] {one}',
        'flow_sim_finished_handed_off'    => 'O bot parou: [o|a] {one} assume a conversa.',
        'inbox_quick_replies_description' => 'Respostas salvas que [seu|sua] {one} insere digitando / e o atalho.',
    ],
];
