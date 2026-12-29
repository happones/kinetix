<?php

declare(strict_types=1);

/*
 * The texts that name the team, with its word left out, for
 * `kinetix.translations.terms`. The default word gives back the shipped text
 * (KinetixWordingTest).
 * `[a|an]`: before a consonant | before a vowel.
 */
return [
    'default' => ['one' => 'team', 'many' => 'teams'],

    'presets' => [
        'organization' => ['one' => 'organization', 'many' => 'organizations'],
        'company'      => ['one' => 'company', 'many' => 'companies'],
        'business'     => ['one' => 'business', 'many' => 'businesses'],
        'workspace'    => ['one' => 'workspace', 'many' => 'workspaces'],
    ],

    // The tenant.
    'team' => [
        'billing_manage_forbidden'                => 'You can\'t change this {one}\'s billing.',
        'billing_cancel_confirm_description'      => 'It stays active until the end of the period you already paid for, then the {one} moves to the free plan.',
        'billing_switch_free_confirm_description' => 'Your current subscription is canceled and the {one} moves to the :plan plan, with its limits.',
        'announcements_empty_hint_team'           => 'Publish your first announcement — the people in this {one} will see it.',
        'announcements_global_readonly'           => 'Platform-wide — edit it outside [a|an] {one}',
        'role_global_hint'                        => 'This role applies to every {one}; only a super-admin can modify it.',
        'role_global_create_label'                => 'Global role (all {many})',
        'role_global_create_hint'                 => 'Visible in every {one}. Only super-admins can modify it later.',
        'member_reserved_roles'                   => '{roles} is reserved for the {one} owner and can\'t be given to members.',
        'members_already_member'                  => 'This person is already a member of this {one}.',
        'no_team_title'                           => 'You\'re not part of any {one} yet',
        'no_team_intro'                           => ':account isn\'t in any {one}.',
        'no_team_ask'                             => 'Ask an administrator of your {one} to invite you.',
        'no_team_create'                          => 'Create my {one}',
        'teams_switch'                            => 'Switch {one}',
        'teams_select'                            => 'Select [a|an] {one}',
        'teams_new'                               => 'New {one}',
        'permissions_role_in_use'                 => 'The :role role is still assigned to :count member(s) in this {one}. Reassign them before deleting it.',
        'channel_agents_empty'                    => 'There are no {one} members to choose from.',
        'teams_search'                            => 'Search {many}',
        'teams_search_empty'                      => 'No {many} found.',
        'teams_showing'                           => 'Showing :shown of :total {many}',
        'notification_routing_eligible_hint'      => 'Reaches every {one} member who holds the permission this notification needs, checked when it is sent.',
        'notification_routing_groups_description' => 'Named sets of {one} members that notifications can be routed to.',
    ],

    // The people who answer the conversations.
    'staff' => [
        'inbox_note_placeholder'          => 'Write a note for your {one}…',
        'inbox_note_hint'                 => 'Only your {one} sees notes.',
        'flows_description'               => 'Bots that answer your lines on their own and hand conversations to your {one} when needed.',
        'flow_node_handoff'               => 'Hand to the {one}',
        'flow_field_note'                 => 'Note for the {one}',
        'flow_sim_handoff'                => 'Handed to the {one}',
        'flow_sim_finished_handed_off'    => 'The bot stopped: the {one} takes over.',
        'inbox_quick_replies_description' => 'Saved answers your {one} inserts by typing / and their shortcut.',
    ],
];
