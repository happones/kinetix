<?php

declare(strict_types=1);

/*
 * The texts that name the team, with its word left out, for
 * `kinetix.translations.terms`. The default word gives back the shipped text
 * (KinetixWordingTest).
 * `[этого|этой|этого]`: masculine | feminine | neuter.
 */
return [
    'default' => ['one' => 'команда', 'many' => 'команды', 'gender' => 'f', 'genitive' => 'команды', 'dative' => 'команде', 'accusative' => 'команду', 'prepositional' => 'команде', 'many_genitive' => 'команд', 'many_prepositional' => 'командах'],

    'presets' => [
        'organization' => ['one' => 'организация', 'many' => 'организации', 'gender' => 'f', 'genitive' => 'организации', 'dative' => 'организации', 'accusative' => 'организацию', 'prepositional' => 'организации', 'many_genitive' => 'организаций', 'many_prepositional' => 'организациях'],
        'company'      => ['one' => 'компания', 'many' => 'компании', 'gender' => 'f', 'genitive' => 'компании', 'dative' => 'компании', 'accusative' => 'компанию', 'prepositional' => 'компании', 'many_genitive' => 'компаний', 'many_prepositional' => 'компаниях'],
        'business'     => ['one' => 'бизнес', 'many' => 'бизнесы', 'gender' => 'm', 'genitive' => 'бизнеса', 'dative' => 'бизнесу', 'accusative' => 'бизнес', 'prepositional' => 'бизнесе', 'many_genitive' => 'бизнесов', 'many_prepositional' => 'бизнесах'],
        'workspace'    => ['one' => 'рабочее пространство', 'many' => 'рабочие пространства', 'gender' => 'n', 'genitive' => 'рабочего пространства', 'dative' => 'рабочему пространству', 'accusative' => 'рабочее пространство', 'prepositional' => 'рабочем пространстве', 'many_genitive' => 'рабочих пространств', 'many_prepositional' => 'рабочих пространствах'],
    ],

    // The tenant.
    'team' => [
        'billing_manage_forbidden'                => 'Вы не можете изменить оплату [этого|этой|этого] {genitive}.',
        'billing_cancel_confirm_description'      => 'Она остаётся активной до конца уже оплаченного периода, после чего {one} перейдёт на бесплатный тариф.',
        'billing_switch_free_confirm_description' => 'Текущая подписка будет отменена, и {one} перейдёт на тариф :plan с его ограничениями.',
        'announcements_empty_hint_team'           => 'Опубликуйте первое объявление — его увидят участники [этого|этой|этого] {genitive}.',
        'announcements_global_readonly'           => 'Общее объявление — редактируйте вне {genitive}',
        'role_global_hint'                        => 'Эта роль действует во всех {many_prepositional}; изменить её может только суперадминистратор.',
        'role_global_create_label'                => 'Глобальная роль (все {many})',
        'role_global_create_hint'                 => 'Видна во всех {many_prepositional}. Изменять её смогут только суперадминистраторы.',
        'member_reserved_roles'                   => '{roles} зарезервирована за владельцем {genitive} и не может быть назначена участникам.',
        'members_already_member'                  => 'Этот человек уже состоит в [этом|этой|этом] {prepositional}.',
        'no_team_title'                           => 'Вы пока не состоите ни в [одном|одной|одном] {prepositional}',
        'no_team_intro'                           => ':account не состоит ни в [одном|одной|одном] {prepositional}.',
        'no_team_ask'                             => 'Попросите администратора [вашего|вашей|вашего] {genitive} пригласить вас.',
        'no_team_create'                          => 'Создать [мой|мою|моё] {accusative}',
        'teams_switch'                            => 'Сменить {accusative}',
        'teams_select'                            => 'Выберите {accusative}',
        'teams_new'                               => '[Новый|Новая|Новое] {one}',
        'permissions_role_in_use'                 => 'Роль :role всё ещё назначена :count участнику(ам) [этого|этой|этого] {genitive}. Переназначьте их перед удалением.',
        'channel_agents_empty'                    => 'Нет участников {genitive} для выбора.',
        'teams_search'                            => 'Поиск {many_genitive}',
        'teams_search_empty'                      => '{Many} не найдены.',
        'teams_showing'                           => 'Показано :shown из :total {many_genitive}',
        'notification_routing_eligible_hint'      => 'Охватывает всех участников {genitive}, у которых есть разрешение, необходимое для этого уведомления; проверяется при отправке.',
        'notification_routing_groups_description' => 'Наборы участников {genitive}, которым можно направлять уведомления.',
    ],

    // The people who answer the conversations.
    'staff' => [
        'inbox_note_placeholder'          => 'Напишите заметку для {genitive}…',
        'inbox_note_hint'                 => 'Заметки видит только [ваш|ваша|ваше] {one}.',
        'flows_description'               => 'Боты, которые сами отвечают на ваших линиях и передают разговоры {dative}, когда это нужно.',
        'flow_node_handoff'               => 'Передать {dative}',
        'flow_field_note'                 => 'Заметка для {genitive}',
        'flow_sim_handoff'                => 'Передано {dative}',
        'flow_sim_finished_handed_off'    => 'Бот остановлен: разговор берёт {one}.',
        'inbox_quick_replies_description' => 'Сохранённые ответы, которые {one} вставляет, набрав / и сокращение.',
    ],
];
