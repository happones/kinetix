<?php

declare(strict_types=1);

/*
 * The texts that name the team, with its word left out, for
 * `kinetix.translations.terms`. The default word gives back the shipped text
 * (KinetixWordingTest).
 */
return [
    'default' => ['one' => 'チーム'],

    'presets' => [
        'organization' => ['one' => '組織'],
        'company'      => ['one' => '会社'],
        'business'     => ['one' => '事業所'],
        'workspace'    => ['one' => 'ワークスペース'],
    ],

    // The tenant.
    'team' => [
        'billing_manage_forbidden'                => 'この{one}の請求は変更できません。',
        'billing_cancel_confirm_description'      => 'お支払い済みの期間の終わりまでは有効で、その後{one}は無料プランに移行します。',
        'billing_switch_free_confirm_description' => '現在のサブスクリプションはキャンセルされ、{one}は :plan プランとその上限に移行します。',
        'announcements_empty_hint_team'           => '最初のお知らせを公開すると、この{one}のメンバーに表示されます。',
        'announcements_global_readonly'           => '全体向け — {one}外で編集してください',
        'role_global_hint'                        => 'このロールはすべての{one}に適用されます。変更できるのはスーパー管理者のみです。',
        'role_global_create_label'                => 'グローバルロール（全{one}）',
        'role_global_create_hint'                 => 'すべての{one}で表示されます。後から変更できるのはスーパー管理者のみです。',
        'member_reserved_roles'                   => '{roles} は{one}のオーナー専用で、メンバーには割り当てられません。',
        'members_already_member'                  => 'この人は既にこの{one}のメンバーです。',
        'no_team_title'                           => 'まだどの{one}にも所属していません',
        'no_team_intro'                           => ':account はどの{one}にも所属していません。',
        'no_team_ask'                             => '{one}の管理者に招待を依頼してください。',
        'no_team_create'                          => '自分の{one}を作成',
        'teams_switch'                            => '{one}を切り替え',
        'teams_select'                            => '{one}を選択',
        'teams_new'                               => '新しい{one}',
        'permissions_role_in_use'                 => ':role ロールはこの{one}の :count 人のメンバーに割り当てられています。削除する前に再割り当てしてください。',
        'channel_agents_empty'                    => '選べる{one}メンバーがいません。',
        'teams_search'                            => '{one}を検索',
        'teams_search_empty'                      => '{one}が見つかりません。',
        'teams_showing'                           => ':total 件中 :shown 件の{one}を表示',
        'notification_routing_eligible_hint'      => 'この通知に必要な権限を持つ{one}メンバー全員に届きます（送信時に確認されます）。',
        'notification_routing_groups_description' => '通知の宛先にできる、{one}メンバーのまとまりです。',
    ],

    // The people who answer the conversations.
    'staff' => [
        'inbox_note_placeholder'          => '{one}向けのメモを入力…',
        'inbox_note_hint'                 => 'メモは{one}だけが見られます。',
        'flows_description'               => '回線への問い合わせにボットが自動で応答し、必要に応じて会話を{one}に引き継ぎます。',
        'flow_node_handoff'               => '{one}に引き継ぐ',
        'flow_field_note'                 => '{one}へのメモ',
        'flow_sim_handoff'                => '{one}に引き継ぎました',
        'flow_sim_finished_handed_off'    => 'ボットが停止しました。{one}が引き継ぎます。',
        'inbox_quick_replies_description' => '{one}が / とショートカットを入力して挿入できる保存済みの返信です。',
    ],
];
