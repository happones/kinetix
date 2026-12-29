<?php

declare(strict_types=1);

/*
 * The texts that name the team, with its word left out, for
 * `kinetix.translations.terms`. The default word gives back the shipped text
 * (KinetixWordingTest).
 * `[este|esta]`: masculine | feminine.
 */
return [
    'default' => ['one' => 'equipo', 'many' => 'equipos', 'gender' => 'm'],

    'presets' => [
        'organization' => ['one' => 'organización', 'many' => 'organizaciones', 'gender' => 'f'],
        'company'      => ['one' => 'empresa', 'many' => 'empresas', 'gender' => 'f'],
        'business'     => ['one' => 'negocio', 'many' => 'negocios', 'gender' => 'm'],
        'workspace'    => ['one' => 'espacio de trabajo', 'many' => 'espacios de trabajo', 'gender' => 'm'],
    ],

    // The tenant.
    'team' => [
        'billing_manage_forbidden'                => 'No puedes cambiar la facturación de [este|esta] {one}.',
        'billing_cancel_confirm_description'      => 'Sigue activa hasta el final del periodo que ya pagaste; después [el|la] {one} pasa al plan gratuito.',
        'billing_switch_free_confirm_description' => 'Tu suscripción actual se cancela y [el|la] {one} pasa al plan :plan, con sus límites.',
        'announcements_empty_hint_team'           => 'Publica tu primer aviso — lo verá la gente de [este|esta] {one}.',
        'announcements_global_readonly'           => 'De plataforma: edítalo fuera de [un|una] {one}',
        'role_global_hint'                        => 'Este rol aplica a [todos los|todas las] {many}; solo un superadministrador puede modificarlo.',
        'role_global_create_label'                => 'Rol global ([todos los|todas las] {many})',
        'role_global_create_hint'                 => 'Visible en [todos los|todas las] {many}. Solo los superadministradores podrán modificarlo después.',
        'member_reserved_roles'                   => '{roles} está reservado para el propietario [del|de la] {one} y no se puede asignar a miembros.',
        'members_already_member'                  => 'Esta persona ya es miembro de [este|esta] {one}.',
        'no_team_title'                           => 'Aún no perteneces a [ningún|ninguna] {one}',
        'no_team_intro'                           => ':account no está en [ningún|ninguna] {one}.',
        'no_team_ask'                             => 'Pide a un administrador de tu {one} que te invite.',
        'no_team_create'                          => 'Crear mi {one}',
        'teams_switch'                            => 'Cambiar de {one}',
        'teams_select'                            => 'Selecciona [un|una] {one}',
        'teams_new'                               => '[Nuevo|Nueva] {one}',
        'permissions_role_in_use'                 => 'El rol :role sigue asignado a :count miembro(s) de [este|esta] {one}. Reasígnalos antes de eliminarlo.',
        'channel_agents_empty'                    => 'No hay miembros [del|de la] {one} para elegir.',
        'teams_search'                            => 'Buscar {many}',
        'teams_search_empty'                      => 'No se encontraron {many}.',
        'teams_showing'                           => 'Mostrando :shown de :total {many}',
        'notification_routing_eligible_hint'      => 'Llega a todos los miembros [del|de la] {one} que tienen el permiso que requiere esta notificación, comprobado al enviarla.',
        'notification_routing_groups_description' => 'Conjuntos de miembros [del|de la] {one} a los que se pueden enrutar notificaciones.',
    ],

    // The people who answer the conversations.
    'staff' => [
        'inbox_note_placeholder'          => 'Escribe una nota para tu {one}…',
        'inbox_note_hint'                 => 'Solo tu {one} ve las notas.',
        'flows_description'               => 'Bots que atienden tus líneas solos y pasan las conversaciones a tu {one} cuando hace falta.',
        'flow_node_handoff'               => 'Pasar [al|a la] {one}',
        'flow_field_note'                 => 'Nota para [el|la] {one}',
        'flow_sim_handoff'                => 'Pasado [al|a la] {one}',
        'flow_sim_finished_handed_off'    => 'El bot se detuvo: [el|la] {one} toma la conversación.',
        'inbox_quick_replies_description' => 'Respuestas guardadas que tu {one} inserta escribiendo / y su atajo.',
    ],
];
