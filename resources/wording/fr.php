<?php

declare(strict_types=1);

/*
 * The texts that name the team, with its word left out, for
 * `kinetix.translations.terms`. The default word gives back the shipped text
 * (KinetixWordingTest).
 * `[ce|cette|cet|cette]`: masculine | feminine | masculine before a vowel | feminine before a vowel.
 */
return [
    'default' => ['one' => 'équipe', 'many' => 'équipes', 'gender' => 'f'],

    'presets' => [
        'organization' => ['one' => 'organisation', 'many' => 'organisations', 'gender' => 'f'],
        'company'      => ['one' => 'entreprise', 'many' => 'entreprises', 'gender' => 'f'],
        'business'     => ['one' => 'établissement', 'many' => 'établissements', 'gender' => 'm'],
        'workspace'    => ['one' => 'espace de travail', 'many' => 'espaces de travail', 'gender' => 'm'],
    ],

    // The tenant.
    'team' => [
        'billing_manage_forbidden'                => 'Vous ne pouvez pas modifier la facturation de [ce|cette|cet|cette] {one}.',
        'billing_cancel_confirm_description'      => 'Il reste actif jusqu\'à la fin de la période déjà payée, puis [le |la |l\'|l\']{one} passe au plan gratuit.',
        'billing_switch_free_confirm_description' => 'Votre abonnement actuel est annulé et [le |la |l\'|l\']{one} passe au plan :plan, avec ses limites.',
        'announcements_empty_hint_team'           => 'Publiez votre première annonce — les membres de [ce|cette|cet|cette] {one} la verront.',
        'announcements_global_readonly'           => 'Annonce de plateforme — modifiez-la hors d’[un|une|un|une] {one}',
        'role_global_hint'                        => 'Ce rôle s\'applique à [tous|toutes|tous|toutes] les {many} ; seul un super-administrateur peut le modifier.',
        'role_global_create_label'                => 'Rôle global ([tous|toutes|tous|toutes] les {many})',
        'role_global_create_hint'                 => 'Visible dans [tous|toutes|tous|toutes] les {many}. Seuls les super-administrateurs pourront le modifier ensuite.',
        'member_reserved_roles'                   => '{roles} est réservé au propriétaire [du |de la |de l\'|de l\']{one} et ne peut pas être attribué aux membres.',
        'members_already_member'                  => 'Cette personne est déjà membre de [ce|cette|cet|cette] {one}.',
        'no_team_title'                           => 'Vous ne faites encore partie d\'[aucun|aucune|aucun|aucune] {one}',
        'no_team_intro'                           => ':account ne fait partie d\'[aucun|aucune|aucun|aucune] {one}.',
        'no_team_ask'                             => 'Demandez à un administrateur de votre {one} de vous inviter.',
        'no_team_create'                          => 'Créer [mon|ma|mon|mon] {one}',
        'teams_switch'                            => 'Changer [de |de |d’|d’]{one}',
        'teams_select'                            => 'Sélectionner [un|une|un|une] {one}',
        'teams_new'                               => '[Nouveau|Nouvelle|Nouvel|Nouvelle] {one}',
        'permissions_role_in_use'                 => 'Le rôle :role est encore attribué à :count membre(s) de [ce|cette|cet|cette] {one}. Réattribuez-les avant de le supprimer.',
        'channel_agents_empty'                    => 'Aucun membre [du |de la |de l’|de l’]{one} à choisir.',
        'teams_search'                            => 'Rechercher des {many}',
        'teams_search_empty'                      => '[Aucun|Aucune|Aucun|Aucune] {one} [trouvé|trouvée|trouvé|trouvée].',
        'teams_showing'                           => 'Affichage de :shown sur :total {many}',
        'notification_routing_eligible_hint'      => 'Atteint tous les membres [du |de la |de l’|de l’]{one} disposant de la permission requise par cette notification, vérifiée à l’envoi.',
        'notification_routing_groups_description' => 'Ensembles de membres [du |de la |de l’|de l’]{one} vers lesquels router des notifications.',
    ],

    // The people who answer the conversations.
    'staff' => [
        'inbox_note_placeholder'          => 'Écrivez une note pour votre {one}…',
        'inbox_note_hint'                 => '[Seul|Seule|Seul|Seule] votre {one} voit les notes.',
        'flows_description'               => 'Des bots qui répondent seuls sur vos lignes et transmettent les conversations à votre {one} si nécessaire.',
        'flow_node_handoff'               => 'Transmettre [au |à la |à l’|à l’]{one}',
        'flow_field_note'                 => 'Note pour [le |la |l’|l’]{one}',
        'flow_sim_handoff'                => 'Transmis [au |à la |à l’|à l’]{one}',
        'flow_sim_finished_handed_off'    => 'Le bot s’est arrêté : [le |la |l’|l’]{one} prend le relais.',
        'inbox_quick_replies_description' => 'Réponses enregistrées que votre {one} insère en tapant / suivi de leur raccourci.',
    ],
];
