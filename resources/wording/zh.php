<?php

declare(strict_types=1);

/*
 * The texts that name the team, with its word left out, for
 * `kinetix.translations.terms`. The default word gives back the shipped text
 * (KinetixWordingTest).
 */
return [
    'default' => ['one' => '团队'],

    'presets' => [
        'organization' => ['one' => '组织'],
        'company'      => ['one' => '公司'],
        'business'     => ['one' => '企业'],
        'workspace'    => ['one' => '工作区'],
    ],

    // The tenant.
    'team' => [
        'billing_manage_forbidden'                => '你无法更改此{one}的账单。',
        'billing_cancel_confirm_description'      => '订阅将保持有效直到已付费周期结束，之后{one}将切换到免费套餐。',
        'billing_switch_free_confirm_description' => '当前订阅将被取消，{one}将切换到 :plan 套餐并适用其限制。',
        'announcements_empty_hint_team'           => '发布第一条公告 — 本{one}的成员都会看到。',
        'announcements_global_readonly'           => '全平台公告 — 请在{one}之外编辑',
        'role_global_hint'                        => '该角色适用于所有{one}；只有超级管理员可以修改。',
        'role_global_create_label'                => '全局角色（所有{one}）',
        'role_global_create_hint'                 => '在所有{one}中可见。之后只有超级管理员可以修改。',
        'member_reserved_roles'                   => '{roles} 仅限{one}所有者，无法分配给成员。',
        'members_already_member'                  => '此人已是该{one}的成员。',
        'no_team_title'                           => '你还没有加入任何{one}',
        'no_team_intro'                           => ':account 尚未加入任何{one}。',
        'no_team_ask'                             => '请让{one}管理员邀请你。',
        'no_team_create'                          => '创建我的{one}',
        'teams_switch'                            => '切换{one}',
        'teams_select'                            => '选择{one}',
        'teams_new'                               => '新建{one}',
        'permissions_role_in_use'                 => ':role 角色仍分配给该{one}的 :count 名成员。请先重新分配后再删除。',
        'channel_agents_empty'                    => '没有可选的{one}成员。',
        'teams_search'                            => '搜索{one}',
        'teams_search_empty'                      => '未找到{one}。',
        'teams_showing'                           => '显示 :shown / :total 个{one}',
        'notification_routing_eligible_hint'      => '送达所有拥有此通知所需权限的{one}成员（在发送时检查）。',
        'notification_routing_groups_description' => '可作为通知路由对象的{one}成员集合。',
    ],

    // The people who answer the conversations.
    'staff' => [
        'inbox_note_placeholder'          => '给{one}写一条备注…',
        'inbox_note_hint'                 => '只有{one}成员能看到备注。',
        'flows_description'               => '机器人自动应答你的线路，并在需要时将会话转交给{one}。',
        'flow_node_handoff'               => '转交{one}',
        'flow_field_note'                 => '给{one}的备注',
        'flow_sim_handoff'                => '已转交{one}',
        'flow_sim_finished_handed_off'    => '机器人已停止：由{one}接管。',
        'inbox_quick_replies_description' => '{one}输入 / 和快捷词即可插入的预设回复。',
    ],
];
