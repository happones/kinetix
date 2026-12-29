<?php

declare(strict_types=1);

/*
 * The texts that name the team, with its word left out, for
 * `kinetix.translations.terms`. The default word gives back the shipped text
 * (KinetixWordingTest).
 * `[der|die|das]`: masculine | feminine | neuter.
 */
return [
    'default' => ['one' => 'Team', 'many' => 'Teams', 'gender' => 'n', 'genitive' => 'Teams'],

    'presets' => [
        'organization' => ['one' => 'Organisation', 'many' => 'Organisationen', 'gender' => 'f', 'genitive' => 'Organisation'],
        'company'      => ['one' => 'Unternehmen', 'many' => 'Unternehmen', 'gender' => 'n', 'genitive' => 'Unternehmens'],
        'business'     => ['one' => 'Betrieb', 'many' => 'Betriebe', 'gender' => 'm', 'genitive' => 'Betriebs'],
        'workspace'    => ['one' => 'Arbeitsbereich', 'many' => 'Arbeitsbereiche', 'gender' => 'm', 'genitive' => 'Arbeitsbereichs'],
    ],

    // The tenant.
    'team' => [
        'billing_manage_forbidden'                => 'Sie können die Abrechnung [dieses|dieser|dieses] {genitive} nicht ändern.',
        'billing_cancel_confirm_description'      => 'Es bleibt bis zum Ende des bereits bezahlten Zeitraums aktiv, danach wechselt [der|die|das] {one} in den kostenlosen Plan.',
        'billing_switch_free_confirm_description' => 'Ihr aktuelles Abonnement wird gekündigt und [der|die|das] {one} wechselt in den Plan :plan mit dessen Limits.',
        'announcements_empty_hint_team'           => 'Veröffentlichen Sie Ihre erste Ankündigung — die Mitglieder [dieses|dieser|dieses] {genitive} sehen sie.',
        'announcements_global_readonly'           => 'Plattformweit — außerhalb [eines|einer|eines] {genitive} bearbeiten',
        'role_global_hint'                        => 'Diese Rolle gilt für [jeden|jede|jedes] {one}; nur ein Super-Admin kann sie ändern.',
        'role_global_create_label'                => 'Globale Rolle (alle {many})',
        'role_global_create_hint'                 => 'In [jedem|jeder|jedem] {one} sichtbar. Nur Super-Admins können sie später ändern.',
        'member_reserved_roles'                   => '{roles} ist dem Inhaber [des|der|des] {genitive} vorbehalten und kann Mitgliedern nicht zugewiesen werden.',
        'members_already_member'                  => 'Diese Person ist bereits Mitglied [dieses|dieser|dieses] {genitive}.',
        'no_team_title'                           => 'Du gehörst noch [keinem|keiner|keinem] {one} an',
        'no_team_intro'                           => ':account ist in [keinem|keiner|keinem] {one}.',
        'no_team_ask'                             => 'Bitte eine Administratorin oder einen Administrator [deines|deiner|deines] {genitive}, dich einzuladen.',
        'no_team_create'                          => '[Meinen|Meine|Mein] {one} erstellen',
        'teams_switch'                            => '{one} wechseln',
        'teams_select'                            => '{one} auswählen',
        'teams_new'                               => '[Neuer|Neue|Neues] {one}',
        'permissions_role_in_use'                 => 'Die Rolle :role ist in [diesem|dieser|diesem] {one} noch :count Mitglied(ern) zugewiesen. Weisen Sie sie neu zu, bevor Sie die Rolle löschen.',
        'channel_agents_empty'                    => 'Es gibt keine Mitglieder [des|der|des] {genitive} zur Auswahl.',
        'teams_search'                            => '{many} durchsuchen',
        'teams_search_empty'                      => 'Keine {many} gefunden.',
        'notification_routing_eligible_hint'      => 'Erreicht jedes Mitglied [des|der|des] {genitive} mit der Berechtigung, die diese Benachrichtigung erfordert, geprüft zum Zeitpunkt des Versands.',
        'notification_routing_groups_description' => 'Benannte Gruppen von Mitgliedern [des|der|des] {genitive}, an die Benachrichtigungen geroutet werden können.',
    ],

    // The people who answer the conversations.
    'staff' => [
        'inbox_note_placeholder'          => 'Notiz für [Ihren|Ihre|Ihr] {one} schreiben…',
        'inbox_note_hint'                 => 'Nur [Ihr|Ihre|Ihr] {one} sieht Notizen.',
        'flows_description'               => 'Bots, die Ihre Leitungen selbstständig beantworten und Unterhaltungen bei Bedarf an [Ihren|Ihre|Ihr] {one} übergeben.',
        'flow_node_handoff'               => 'An [den|die|das] {one} übergeben',
        'flow_field_note'                 => 'Notiz für [den|die|das] {one}',
        'flow_sim_handoff'                => 'An [den|die|das] {one} übergeben',
        'flow_sim_finished_handed_off'    => 'Der Bot wurde gestoppt: [Der|Die|Das] {one} übernimmt.',
        'inbox_quick_replies_description' => 'Gespeicherte Antworten, die [Ihr|Ihre|Ihr] {one} mit / und ihrem Kürzel einfügt.',
    ],
];
