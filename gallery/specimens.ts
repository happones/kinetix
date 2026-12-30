import { Folder, LayoutDashboard, Settings, Users } from '@lucide/vue';
import { usePage } from '@inertiajs/vue3';
import { defineComponent, h, onBeforeUnmount, ref, type Component } from 'vue';
import KinetixWizard from '@/components/KinetixWizard.vue';
import KinetixChoiceCards from '@/components/KinetixChoiceCards.vue';
import KinetixSetupPage from '@/components/KinetixSetupPage.vue';
import GuidedSetupPage from './GuidedSetupPage.vue';
import KinetixImportModal from '@/components/KinetixImportModal.vue';
import KinetixEmptyState from '@/components/KinetixEmptyState.vue';
import KinetixOnboardingChecklist from '@/components/KinetixOnboardingChecklist.vue';
import KinetixTable from '@/components/KinetixTable.vue';
import KinetixForm from '@/components/KinetixForm.vue';
import KinetixFormSchema from '@/components/KinetixFormSchema.vue';
import KinetixSettingsLayout from '@/components/KinetixSettingsLayout.vue';
import KinetixInfolist from '@/components/KinetixInfolist.vue';
import KinetixMarkdownContent from '@/components/KinetixMarkdownContent.vue';
import KinetixFilePreview from '@/components/KinetixFilePreview.vue';
import KinetixLightboxImage from '@/components/KinetixLightboxImage.vue';
import KinetixDocs from '@/components/KinetixDocs.vue';
import type { KinetixDocsPayload } from '@/types/kinetix';
import KinetixBusinessHours from '@/components/KinetixBusinessHours.vue';
import KinetixGenerator from '@/components/KinetixGenerator.vue';
import KinetixGdprPanel from '@/components/KinetixGdprPanel.vue';
import KinetixTokenManager from '@/components/KinetixTokenManager.vue';
import KinetixWebhookManager from '@/components/KinetixWebhookManager.vue';
import KinetixChannelManager from '@/components/KinetixChannelManager.vue';
import KinetixFlowEditor from '@/components/KinetixFlowEditor.vue';
import KinetixFlowList from '@/components/KinetixFlowList.vue';
import KinetixInbox from '@/components/KinetixInbox.vue';
import KinetixChannelLinker from '@/components/Channels/KinetixChannelLinker.vue';
import KinetixConnectedAccounts from '@/components/KinetixConnectedAccounts.vue';
import KinetixSessions from '@/components/KinetixSessions.vue';
import KinetixSocialButton from '@/components/KinetixSocialButton.vue';
import KinetixRichEditor from '@/components/KinetixRichEditor.vue';
import KinetixNumberField from '@/components/KinetixNumberField.vue';
import KinetixCopyableInput from '@/components/KinetixCopyableInput.vue';
import KinetixMediaLibrary from '@/components/KinetixMediaLibrary.vue';
import KinetixSlider from '@/components/KinetixSlider.vue';
import KinetixRating from '@/components/KinetixRating.vue';
import KinetixPinInput from '@/components/KinetixPinInput.vue';
import KinetixSlugInput from '@/components/KinetixSlugInput.vue';
import KinetixSignaturePad from '@/components/KinetixSignaturePad.vue';
import KinetixPhoneInput from '@/components/KinetixPhoneInput.vue';
import KinetixModeToggle from '@/components/KinetixModeToggle.vue';
import KinetixAccessibilityMenu from '@/components/KinetixAccessibilityMenu.vue';
import KinetixAlert from '@/components/KinetixAlert.vue';
import KinetixAnnouncementBanner from '@/components/KinetixAnnouncementBanner.vue';
import KinetixAnnouncementManager from '@/components/KinetixAnnouncementManager.vue';
import KinetixAnnouncements from '@/components/KinetixAnnouncements.vue';
import KinetixNotificationTrigger from '@/components/KinetixNotificationTrigger.vue';
import KinetixLanguageSwitcher from '@/components/KinetixLanguageSwitcher.vue';
import KinetixTeamSwitcher from '@/components/KinetixTeamSwitcher.vue';
import KinetixOnlineUsers from '@/components/KinetixOnlineUsers.vue';
import KinetixQueueStats from '@/components/KinetixQueueStats.vue';
import KinetixHealthStatus from '@/components/KinetixHealthStatus.vue';
import KinetixTableRepeater from '@/components/KinetixTableRepeater.vue';
import KinetixComments from '@/components/KinetixComments.vue';
import KinetixMailTemplates from '@/components/KinetixMailTemplates.vue';
import KinetixTags from '@/components/KinetixTags.vue';
import KinetixNotificationGroups from '@/components/KinetixNotificationGroups.vue';
import KinetixNotificationPreferences from '@/components/KinetixNotificationPreferences.vue';
import KinetixNotificationRouting from '@/components/KinetixNotificationRouting.vue';
import KinetixCookieConsent from '@/components/KinetixCookieConsent.vue';
import KinetixReportLauncher from '@/components/KinetixReportLauncher.vue';
import KinetixReportRunsTable from '@/components/KinetixReportRunsTable.vue';
import KinetixReportSchedules from '@/components/KinetixReportSchedules.vue';
import KinetixReportsCenter from '@/components/KinetixReportsCenter.vue';
import KinetixConfidentialUnlock from '@/components/KinetixConfidentialUnlock.vue';
import ImporterOptions from '@/components/Importer/ImporterOptions.vue';
import KinetixPageFooter from '@/components/KinetixPageFooter.vue';
import ImporterMapping from '@/components/Importer/ImporterMapping.vue';
import ImporterMode from '@/components/Importer/ImporterMode.vue';

/** A docs payload around a page of the API reference fixture. */
const apiReferenceDocs = (
    slug: string,
    title: string,
    page: Pick<KinetixDocsPayload['page'], 'html' | 'toc'>,
): KinetixDocsPayload => ({
    sections: [
        { key: 'guide', title: 'Guide', url: '/docs/guide', active: false },
        { key: 'api', title: 'Acme API', url: '/docs/api', active: true },
    ],
    section: {
        key: 'api',
        title: 'Acme API',
        downloads: [
            { format: 'postman', url: '/docs/api/postman.json' },
            { format: 'openapi', url: '/docs/api/openapi.json' },
        ],
    },
    navigation: [
        {
            title: '',
            pages: [
                { title: 'Acme API', url: '/docs/api', active: slug === '' },
            ],
        },
        {
            title: 'Endpoints',
            pages: [
                {
                    title: 'Products',
                    url: '/docs/api/products',
                    active: slug === 'products',
                },
                { title: 'Orders', url: '/docs/api/orders', active: false },
            ],
        },
    ],
    page: {
        ...page,
        slug,
        title,
        description: '',
        group: slug === '' ? '' : 'Endpoints',
        layout: 'reference',
        locale: 'en',
        fallback: false,
        updatedAt: null,
        editUrl: null,
    },
    previous: null,
    next: null,
    searchUrl: '/docs/search.json',
    meta: { title, description: '', url: '' },
});

// The onboarding checklist's `sidebar` variant is sized for a navigation rail,
// so the specimens frame it in a mock one — nav rows above, the account row
// below — instead of floating it on a blank card.
const RAIL_ITEMS: Array<[Component, string]> = [
    [LayoutDashboard, 'Dashboard'],
    [Folder, 'Projects'],
    [Users, 'Members'],
    [Settings, 'Settings'],
];

const railRow = (icon: Component, label: string, collapsed: boolean) =>
    collapsed
        ? h(
              'div',
              {
                  class: 'size-8 grid place-items-center rounded-md text-muted-foreground',
              },
              [h(icon, { class: 'size-4' })],
          )
        : h(
              'div',
              {
                  class: 'gap-2 px-2 py-1.5 flex items-center rounded-md text-sm text-muted-foreground',
              },
              [h(icon, { class: 'size-4' }), label],
          );

const railAccount = (collapsed: boolean) =>
    h(
        'div',
        {
            class: collapsed
                ? 'size-8 mt-1 grid place-items-center'
                : 'gap-2 mt-1 px-2 py-1.5 flex items-center rounded-md',
        },
        [
            h('span', { class: 'size-6 rounded-full bg-muted-foreground/30' }),
            collapsed
                ? null
                : h(
                      'span',
                      { class: 'text-sm text-foreground' },
                      'Ada Lovelace',
                  ),
        ],
    );

/**
 * A mock shadcn sidebar. `collapsed` reproduces the real contract the checklist
 * keys off — the root carries `group` + `data-collapsible="icon"`, exactly as
 * shadcn-vue's `<Sidebar collapsible="icon">` does once the rail collapses — so
 * `group-data-[collapsible=icon]:hidden` on the block matches and it folds away
 * on its own. The specimen proves that instead of asserting it.
 */
const onboardingRail = (collapsed: boolean): Component => ({
    render() {
        return h(
            'div',
            {
                class: [
                    'group gap-1 p-2 h-[26rem] flex flex-col rounded-lg border border-border bg-muted/40',
                    collapsed ? 'w-14' : 'w-64',
                ],
                'data-collapsible': collapsed ? 'icon' : '',
            },
            [
                ...RAIL_ITEMS.map(([icon, label]) =>
                    railRow(icon, label, collapsed),
                ),
                h('div', { class: 'flex-1' }),
                h(KinetixOnboardingChecklist, { variant: 'sidebar' }),
                railAccount(collapsed),
            ],
        );
    },
});

const OnboardingSidebarShowcase = onboardingRail(false);

/** Expanded next to icon-collapsed — the block is there, then it isn't. */
const OnboardingSidebarCollapsedShowcase: Component = {
    render() {
        const column = (caption: string, rail: Component) =>
            h('div', { class: 'gap-2 flex flex-col' }, [
                h(
                    'span',
                    {
                        class: 'text-xs font-medium whitespace-nowrap text-muted-foreground',
                    },
                    caption,
                ),
                h(rail),
            ]);

        return h('div', { class: 'gap-6 flex items-start' }, [
            column('Expanded', onboardingRail(false)),
            column('Collapsed', onboardingRail(true)),
        ]);
    },
};

// Slug + signature showcase for the gallery.
const SlugSignatureShowcase: Component = {
    render() {
        return h('div', { class: 'flex flex-col gap-4' }, [
            h(KinetixSlugInput, {
                value: 'my-first-post',
                config: { from: 'title', separator: '-' },
            }),
            h(KinetixSignaturePad, { config: { height: 140 } }),
        ]);
    },
};

// A showcase of the new interactive input fields for the gallery.
const InputFieldsShowcase: Component = {
    render() {
        return h('div', { class: 'flex flex-col gap-5' }, [
            h(KinetixSlider, {
                value: 60,
                config: { min: 0, max: 100, step: 5 },
            }),
            h(KinetixRating, {
                value: 3.5,
                config: { max: 5, allowHalf: true },
            }),
            h(KinetixPinInput, {
                value: '1234',
                config: { length: 6, otp: true },
            }),
        ]);
    },
};

// A showcase of NumberField formats for the gallery.
const NumberFieldShowcase: Component = {
    render() {
        return h('div', { class: 'flex flex-col gap-3' }, [
            h(KinetixNumberField, {
                value: 12,
                config: { min: 0, max: 99, step: 1 },
            }),
            h(KinetixNumberField, {
                value: 0.075,
                config: {
                    format: 'percent',
                    step: 0.005,
                    decimals: { min: 1, max: 2 },
                },
            }),
            h(KinetixNumberField, {
                value: 1499.99,
                config: { format: 'currency', currency: 'USD', step: 1 },
            }),
        ]);
    },
};

// Period filter — segmented + select variants.
const PeriodFilterShowcase: Component = {
    render() {
        return h('div', { class: 'flex flex-col items-start gap-4' }, [
            h(KinetixPeriodFilter, {
                modelValue: '7d',
                periods: ['90d', '30d', '7d'],
                variant: 'segmented',
            }),
            h(KinetixPeriodFilter, {
                modelValue: '90d',
                periods: ['7d', '30d', '90d', 'year'],
                variant: 'select',
            }),
        ]);
    },
};

// Timezone picker — default (both, grouped) + offset-only + flat-list variants.
const TimezonePickerShowcase: Component = {
    render() {
        const field = (label: string, node: unknown) =>
            h('div', { class: 'space-y-1.5' }, [
                h('p', { class: 'text-sm font-medium text-foreground' }, label),
                node,
            ]);

        return h('div', { class: 'flex w-80 max-w-full flex-col gap-5' }, [
            field(
                'Default — grouped, current time',
                h(KinetixTimezonePicker, {
                    modelValue: 'America/Mexico_City',
                    clearable: true,
                    showCurrentTime: true,
                }),
            ),
            field(
                'Offset only — Americas + Europe',
                h(KinetixTimezonePicker, {
                    modelValue: 'Europe/Madrid',
                    display: 'offset',
                    regions: ['America', 'Europe'],
                }),
            ),
        ]);
    },
};

// Copyable / revealable text inputs for the gallery.
const CopyableInputShowcase: Component = {
    render() {
        return h('div', { class: 'flex flex-col gap-3' }, [
            h(KinetixCopyableInput, {
                value: 'https://app.example.com/invite/7Hk9',
                copyable: true,
            }),
            h(KinetixCopyableInput, {
                value: 'sk_live_8f2c4a1e9b',
                copyable: true,
                revealable: true,
            }),
        ]);
    },
};

// A small, static showcase of a masked vs. revealed confidential field —
// illustrates the concept without needing real backend crypto.
const ConfidentialMaskShowcase: Component = {
    render() {
        const row = (label: string, value: string) =>
            h(
                'div',
                {
                    class: 'flex items-center justify-between rounded-lg border border-border bg-card p-3',
                },
                [
                    h(
                        'span',
                        { class: 'text-sm text-muted-foreground' },
                        label,
                    ),
                    h(
                        'span',
                        { class: 'text-sm font-medium text-foreground' },
                        value,
                    ),
                ],
            );

        return h('div', { class: 'flex flex-col gap-3' }, [
            row('National ID', '•••••••6789'),
            row('National ID (unlocked)', '123-45-6789'),
        ]);
    },
};

// A small showcase of social-auth login buttons for the gallery.
const SocialButtonsShowcase: Component = {
    render() {
        return h(
            'div',
            { class: 'flex flex-col gap-3' },
            ['github', 'google', 'microsoft', 'apple'].map((provider) =>
                h(KinetixSocialButton, { provider, mode: 'login' }),
            ),
        );
    },
};
import KinetixSpotlightTrigger from '@/components/KinetixSpotlightTrigger.vue';
import KinetixAccessibilityPanel from '@/components/KinetixAccessibilityPanel.vue';
import KinetixPricingTable from '@/components/KinetixPricingTable.vue';
import KinetixStatsOverviewWidget from '@/components/KinetixStatsOverviewWidget.vue';
import KinetixTableStats from '@/components/Table/KinetixTableStats.vue';
import ModalScrollPage from './ModalScrollPage.vue';
import ToasterFlashPage from './ToasterFlashPage.vue';
import ResourceCreatePage from './ResourceCreatePage.vue';
import ResourceShowPage from './ResourceShowPage.vue';
import KinetixListWidget from '@/components/KinetixListWidget.vue';
import KinetixPeriodFilter from '@/components/KinetixPeriodFilter.vue';
import KinetixTimezonePicker from '@/components/KinetixTimezonePicker.vue';
import KinetixRatingWidget from '@/components/KinetixRatingWidget.vue';
import KinetixProgressWidget from '@/components/KinetixProgressWidget.vue';
import KinetixHeroWidget from '@/components/KinetixHeroWidget.vue';
import KinetixRangeCalendar from '@/components/KinetixRangeCalendar.vue';
import KinetixDatePicker from '@/components/KinetixDatePicker.vue';
import KinetixDateTimePicker from '@/components/KinetixDateTimePicker.vue';
import KinetixTimePicker from '@/components/KinetixTimePicker.vue';
import KinetixMonthPicker from '@/components/KinetixMonthPicker.vue';
import KinetixYearPicker from '@/components/KinetixYearPicker.vue';
import KinetixWeekPicker from '@/components/KinetixWeekPicker.vue';
import KinetixDateRangePicker from '@/components/KinetixDateRangePicker.vue';
import KinetixAddressPicker from '@/components/KinetixAddressPicker.vue';
import KinetixFileUpload from '@/components/KinetixFileUpload.vue';
import KinetixSelect from '@/components/KinetixSelect.vue';
import KinetixRadioGroup from '@/components/KinetixRadioGroup.vue';
import KinetixTagsInput from '@/components/KinetixTagsInput.vue';
import KinetixKeyValue from '@/components/KinetixKeyValue.vue';
import KinetixCalendar from '@/components/KinetixCalendar.vue';
import KinetixPageHeader from '@/components/KinetixPageHeader.vue';
import KinetixTourTrigger from '@/components/KinetixTourTrigger.vue';
import KinetixTours from '@/components/KinetixTours.vue';
import { useKinetixToursStore } from '@/stores/kinetixTours';
import KinetixImpersonationBanner from '@/components/KinetixImpersonationBanner.vue';
import KinetixActionDropdown from '@/components/KinetixActionDropdown.vue';
import KinetixMemberActivation from '@/components/KinetixMemberActivation.vue';
import KinetixNoTeam from '@/components/KinetixNoTeam.vue';
import KinetixMemberProvisioner from '@/components/KinetixMemberProvisioner.vue';
import KinetixRoleMatrix from '@/components/KinetixRoleMatrix.vue';
import KinetixDevelopers from '@/components/KinetixDevelopers.vue';
import KinetixIntegrationLogs from '@/components/KinetixIntegrationLogs.vue';
import KinetixPdfTemplate from '@/components/KinetixPdfTemplate.vue';
import KinetixPermissionMatrix from '@/components/KinetixPermissionMatrix.vue';
import apiReference from './fixtures/api-reference.json';
import { markdownSample } from './fixtures/markdown';
import KinetixActivityLog from '@/components/KinetixActivityLog.vue';
import KinetixRoleManager from '@/components/KinetixRoleManager.vue';
import KinetixMemberList from '@/components/KinetixMemberList.vue';
import KinetixSubscriptionStatus from '@/components/KinetixSubscriptionStatus.vue';
import KinetixUsageMeters from '@/components/KinetixUsageMeters.vue';
import KinetixInvoicesTable from '@/components/KinetixInvoicesTable.vue';
import KinetixPlanLock from '@/components/KinetixPlanLock.vue';
import KinetixHelpCenter from '@/components/KinetixHelpCenter.vue';
import KinetixHelpArticle from '@/components/KinetixHelpArticle.vue';
import KinetixChartWidget from '@/components/KinetixChartWidget.vue';
import KinetixCustomWidget from '@/components/KinetixCustomWidget.vue';
import KinetixTableWidget from '@/components/KinetixTableWidget.vue';
import KinetixTrialNotice from '@/components/KinetixTrialNotice.vue';
import KinetixWidgetsGrid from '@/components/KinetixWidgetsGrid.vue';
import KinetixKanban from '@/components/KinetixKanban.vue';
import KinetixEventCalendar from '@/components/KinetixEventCalendar.vue';
import KinetixRelationManagers from '@/components/KinetixRelationManagers.vue';

// A QR-looking pattern for the channel linker specimen (not a real code).
const GALLERY_QR = `data:image/svg+xml;utf8,${encodeURIComponent(
    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 21 21" shape-rendering="crispEdges">${Array.from(
        { length: 441 },
        (_, i) => {
            const x = i % 21;
            const y = Math.floor(i / 21);
            const finder = (fx: number, fy: number) =>
                x >= fx && x < fx + 7 && y >= fy && y < fy + 7
                    ? x === fx ||
                      x === fx + 6 ||
                      y === fy ||
                      y === fy + 6 ||
                      (x >= fx + 2 && x <= fx + 4 && y >= fy + 2 && y <= fy + 4)
                    : null;
            const f = finder(0, 0) ?? finder(14, 0) ?? finder(0, 14);
            const on = f ?? (x * 7 + y * 13 + x * y) % 3 === 0;

            return on ? `<rect x="${x}" y="${y}" width="1" height="1"/>` : '';
        },
    ).join('')}</svg>`,
)}`;

// Landscape-ish placeholders for the lightbox specimens (offline, any size).
const scene = (sky: string, hill: string, sun: string) =>
    `data:image/svg+xml;utf8,${encodeURIComponent(
        `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 800"><defs><linearGradient id="s" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${sky}"/><stop offset="1" stop-color="#fff7ed"/></linearGradient></defs><rect width="1200" height="800" fill="url(#s)"/><circle cx="880" cy="250" r="110" fill="${sun}"/><path d="M0 560 Q300 380 620 540 T1200 500 V800 H0Z" fill="${hill}"/><path d="M0 660 Q420 540 800 650 T1200 640 V800 H0Z" fill="${hill}" opacity=".7"/></svg>`,
    )}`;

const LIGHTBOX_SCENES = [
    {
        src: scene('#93c5fd', '#166534', '#fde68a'),
        caption: 'Morning over the valley',
    },
    { src: scene('#fca5a5', '#7c2d12', '#fef3c7'), caption: 'Sunset ridge' },
    { src: scene('#c4b5fd', '#1e3a8a', '#f5f5f4'), caption: 'Moonrise' },
    { src: scene('#a7f3d0', '#365314', '#fef9c3'), caption: 'Spring meadow' },
];

/** Thumbnails grouped into one gallery plus the app-level host. */
const LightboxSpecimen = defineComponent({
    name: 'LightboxSpecimen',
    setup() {
        return () =>
            h('div', { class: 'grid grid-cols-2 gap-3 sm:grid-cols-4' }, [
                ...LIGHTBOX_SCENES.map((photo) =>
                    h(KinetixLightboxImage, {
                        src: photo.src,
                        alt: photo.caption,
                        caption: photo.caption,
                        description: 'Photo gallery specimen',
                        group: 'specimen',
                        imgClass: 'aspect-[4/3] w-full rounded-lg',
                        class: 'w-full',
                    }),
                ),
                h(KinetixFilePreview),
            ]);
    },
});

export interface Specimen {
    name: string;
    title: string;
    component: Component;
    props?: Record<string, unknown>;
    slots?: Record<string, () => unknown>;
    /** Capture width in px (the gallery frame). */
    width?: number;
    /** Viewport height for openSelector / fullPage captures (default 460). */
    height?: number;
    /** Wrap in a card so bare components show realistic in-app chrome. */
    frame?: 'card' | 'bare' | 'page';
    /** Click this selector then capture the full page (for teleported popovers). */
    openSelector?: string;
    /** Capture the full page instead of cropping to #specimen — for content
     * that's `position: fixed` (escapes the frame) but needs no click to show. */
    fullPage?: boolean;
}

// Form layout fixtures (rendered through KinetixFormSchema).
const ti = (name: string, label: string, columnSpan: number | string) => ({
    type: 'text-input',
    name,
    label,
    columnSpan,
    inputType: 'text',
    isDisabled: false,
});

const layouts = {
    grid: [
        {
            type: 'grid',
            columnSpan: 'full',
            columns: 12,
            schema: [
                ti('first', 'First name', 4),
                ti('last', 'Last name', 4),
                ti('mi', 'M.I.', 4),
            ],
        },
    ],
    fieldset: [
        {
            type: 'fieldset',
            heading: 'Address',
            columnSpan: 'full',
            columns: 12,
            schema: [ti('city', 'City', 8), ti('zip', 'ZIP', 4)],
        },
    ],
    tabs: [
        {
            type: 'tabs',
            columnSpan: 'full',
            queryParam: 'tab',
            schema: [
                {
                    type: 'tab',
                    heading: 'Profile',
                    urlKey: 'profile',
                    columns: 12,
                    schema: [ti('name', 'Name', 12)],
                },
                {
                    type: 'tab',
                    heading: 'Security',
                    urlKey: 'security',
                    icon: 'settings',
                    columns: 12,
                    schema: [ti('password', 'Password', 12)],
                },
            ],
        },
    ],
    split: [
        {
            type: 'split',
            columnSpan: 'full',
            schema: [ti('first', 'First', 1), ti('last', 'Last', 1)],
        },
    ],
    placeholder: [
        {
            type: 'placeholder',
            label: 'Account ID',
            content: 'usr_1a2b3c',
            columnSpan: 'full',
        },
        ti('nickname', 'Nickname', 12),
    ],
};

const layoutValues = {
    first: 'Ada',
    last: 'Lovelace',
    mi: 'A',
    city: 'London',
    zip: 'EC1',
    name: 'Ada Lovelace',
    password: '••••••••',
    nickname: 'ada',
};

const col = (name: string, extra: Record<string, unknown> = {}) => ({
    name,
    label: name.charAt(0).toUpperCase() + name.slice(1),
    isSearchable: false,
    isSortable: false,
    alignment: 'left',
    isToggleable: false,
    isToggledHiddenByDefault: false,
    type: 'text',
    ...extra,
});

// --- Relation managers fixture (tabs + modal CRUD + pickers) -----------------
// Drives the Playwright E2E (scripts/e2e-relation-managers.mjs): a tasks
// manager with modal create/edit + dissociate, and a tags manager with
// attach/detach — the exact wiring `RelationManager::toData()` serializes.
const rmAction = (extra: Record<string, unknown>) => ({
    color: null,
    icon: null,
    viewType: 'button',
    openUrlInNewTab: false,
    requiresConfirmation: false,
    ...extra,
});

const rmTable = (
    prefix: string,
    columns: string[],
    rows: Array<Record<string, string>>,
    extra: Record<string, unknown> = {},
) => ({
    heading: null,
    description: null,
    poll: null,
    isStriped: false,
    model: 'token',
    columns: columns.map((c) => col(c, { isSearchable: c === columns[0] })),
    filters: [],
    recordActions: [],
    toolbarActions: [],
    bulkActions: [],
    footerActions: [],
    records: rows.map((r, i) => ({
        id: i + 1,
        values: r,
        icons: {},
        iconColors: {},
        badgeColors: {},
        descriptions: {},
        recordUrl: null,
        actions: [],
    })),
    isPaginated: false,
    paginationPageOptions: [10],
    pagination: null,
    state: { search: '', sort: '', direction: 'asc', filters: {}, perPage: 10 },
    queryPrefix: prefix,
    summaries: {},
    hasSummaries: false,
    savedViewsKey: null,
    ...extra,
});

const rmTasksRowActions = [
    {
        type: 'group',
        name: 'row',
        label: null,
        icon: null,
        actions: [
            rmAction({
                type: 'action',
                name: 'edit',
                label: 'Edit',
                modal: 'edit',
            }),
            rmAction({
                type: 'action',
                name: 'delete',
                label: 'Delete',
                modal: 'delete',
                color: 'danger',
            }),
            rmAction({
                type: 'action',
                name: 'dissociate',
                label: 'Dissociate',
                color: 'danger',
                requiresConfirmation: true,
                modalHeading: 'Dissociate this record?',
                dispatchEvent: 'dissociate-relation',
                dispatchData: { relationship: 'tasks' },
            }),
        ],
    },
];

const relationManagers = [
    {
        title: 'Tasks',
        relationship: 'tasks',
        badge: 2,
        badgeColor: 'primary',
        descriptor: 'demo-tasks-descriptor',
        table: rmTable(
            'tasks_',
            ['title', 'status'],
            [
                { title: 'Ship the audit', status: 'Open' },
                { title: 'Fix the pivot select', status: 'Done' },
            ],
            {
                toolbarActions: [
                    rmAction({
                        type: 'action',
                        name: 'create',
                        label: 'New task',
                        icon: 'plus',
                        modal: 'create',
                    }),
                    rmAction({
                        type: 'action',
                        name: 'associate',
                        label: 'Associate',
                        icon: 'link',
                        color: 'gray',
                        dispatchEvent: 'open-associate',
                        dispatchData: { relationship: 'tasks' },
                    }),
                ],
                recordActions: rmTasksRowActions,
                records: [
                    { title: 'Ship the audit', status: 'Open' },
                    { title: 'Fix the pivot select', status: 'Done' },
                ].map((r, i) => ({
                    id: i + 1,
                    values: r,
                    icons: {},
                    iconColors: {},
                    badgeColors: {},
                    descriptions: {},
                    recordUrl: null,
                    actions: rmTasksRowActions,
                })),
                recordModals: {
                    enabled: true,
                    token: 'demo-tasks-descriptor',
                    source: 'server',
                    hasForm: true,
                    hasInfolist: true,
                    scope: 'relation',
                    createForm: {
                        schema: [
                            {
                                type: 'text-input',
                                name: 'title',
                                label: 'Title',
                            },
                        ],
                        data: { title: '' },
                        rules: {},
                        operation: 'create',
                    },
                },
            },
        ),
    },
    {
        title: 'Tags',
        relationship: 'tags',
        badge: 1,
        badgeColor: 'gray',
        descriptor: 'demo-tags-descriptor',
        table: rmTable('tags_', ['name'], [{ name: 'php' }], {
            toolbarActions: [
                rmAction({
                    type: 'action',
                    name: 'attach',
                    label: 'Attach',
                    icon: 'link',
                    color: 'gray',
                    dispatchEvent: 'open-attach',
                    dispatchData: { relationship: 'tags' },
                }),
            ],
        }),
    },
];

// --- Column showcase fixtures (one specimen per column type) -----------------
// Rendered by `npm run screenshots` into docs/public/screenshots and embedded
// per column section in docs/tables.md, so users SEE each column.
const AVATAR = (bg: string, initials: string) =>
    'data:image/svg+xml;utf8,' +
    encodeURIComponent(
        `<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80"><rect width="80" height="80" fill="${bg}"/><text x="40" y="50" font-family="sans-serif" font-size="30" fill="white" text-anchor="middle">${initials}</text></svg>`,
    );

const columnShowcase = (
    columns: Array<Record<string, unknown>>,
    records: Array<{
        values: Record<string, unknown>;
        icons?: Record<string, string>;
        iconColors?: Record<string, string>;
        badgeColors?: Record<string, string>;
        descriptions?: Record<string, unknown>;
        progress?: Record<string, number>;
        progressColors?: Record<string, string>;
        viewProps?: Record<string, unknown>;
    }>,
) => ({
    heading: null,
    description: null,
    poll: null,
    isStriped: false,
    model: 'token',
    columns,
    filters: [],
    recordActions: [],
    toolbarActions: [],
    bulkActions: [],
    footerActions: [],
    records: records.map((r, i) => ({
        id: i + 1,
        values: r.values,
        icons: r.icons ?? {},
        iconColors: r.iconColors ?? {},
        badgeColors: r.badgeColors ?? {},
        descriptions: r.descriptions ?? {},
        progress: r.progress ?? {},
        progressColors: r.progressColors ?? {},
        viewProps: r.viewProps ?? {},
        recordUrl: null,
        actions: [],
    })),
    isPaginated: false,
    paginationPageOptions: [10],
    pagination: null,
    state: { search: '', sort: '', direction: 'asc', filters: {}, perPage: 10 },
    queryPrefix: '',
    summaries: {},
    hasSummaries: false,
    savedViewsKey: null,
});

const columnSpecimens = [
    {
        name: 'column-text',
        title: 'TextColumn — plain, badge, description, money, dates',
        table: columnShowcase(
            [
                col('customer', { label: 'Customer' }),
                col('plan', { label: 'Plan', isBadge: true }),
                col('tags', { label: 'Tags', isBadge: true }),
                col('mrr', { label: 'MRR', alignment: 'right' }),
                col('renews_at', { label: 'Renews' }),
            ],
            [
                {
                    values: {
                        customer: 'Acme Inc.',
                        plan: 'Pro',
                        tags: ['saas', 'priority'],
                        mrr: '$249.00',
                        renews_at: 'Jul 9, 2026',
                    },
                    badgeColors: { plan: 'success', tags: 'info' },
                    descriptions: {
                        customer: { text: 'ada@acme.dev', position: 'below' },
                    },
                },
                {
                    values: {
                        customer: 'Globex',
                        plan: 'Trial',
                        tags: ['onboarding'],
                        mrr: '$0.00',
                        renews_at: 'Aug 2, 2026',
                    },
                    badgeColors: { plan: 'warning', tags: 'info' },
                    descriptions: {
                        customer: { text: 'ceo@globex.io', position: 'below' },
                    },
                },
                {
                    values: {
                        customer: 'Initech',
                        plan: 'Churned',
                        tags: ['winback', 'legacy'],
                        mrr: '—',
                        renews_at: '—',
                    },
                    badgeColors: { plan: 'gray', tags: 'gray' },
                    descriptions: {
                        customer: { text: 'ops@initech.co', position: 'below' },
                    },
                },
            ],
        ),
    },
    {
        name: 'column-icon',
        title: 'IconColumn — boolean + mapped icons/colors',
        table: columnShowcase(
            [
                col('feature', { label: 'Feature' }),
                col('enabled', {
                    label: 'Enabled',
                    type: 'icon',
                    alignment: 'center',
                }),
                col('health', {
                    label: 'Health',
                    type: 'icon',
                    alignment: 'center',
                }),
            ],
            [
                {
                    values: {
                        feature: 'Broadcasting',
                        enabled: true,
                        health: 'ok',
                    },
                    icons: { enabled: 'check-circle', health: 'activity' },
                    iconColors: { enabled: 'success', health: 'success' },
                },
                {
                    values: {
                        feature: 'Legacy import',
                        enabled: false,
                        health: 'warn',
                    },
                    icons: { enabled: 'x-circle', health: 'alert-triangle' },
                    iconColors: { enabled: 'danger', health: 'warning' },
                },
            ],
        ),
    },
    {
        name: 'column-image',
        title: 'ImageColumn — circular avatars',
        table: columnShowcase(
            [
                col('avatar', {
                    label: '',
                    type: 'image',
                    size: 40,
                    isCircular: true,
                }),
                col('name', { label: 'Member' }),
                col('role', { label: 'Role', isBadge: true }),
            ],
            [
                {
                    values: {
                        avatar: AVATAR('%236366f1', 'AL'),
                        name: 'Ada Lovelace',
                        role: 'Owner',
                    },
                    badgeColors: { role: 'primary' },
                },
                {
                    values: {
                        avatar: AVATAR('%2310b981', 'GH'),
                        name: 'Grace Hopper',
                        role: 'Admin',
                    },
                    badgeColors: { role: 'info' },
                },
            ],
        ),
    },
    {
        name: 'column-color',
        title: 'ColorColumn — swatches',
        table: columnShowcase(
            [
                col('label', { label: 'Label' }),
                col('color', {
                    label: 'Color',
                    type: 'color',
                    isCopyable: true,
                }),
            ],
            [
                { values: { label: 'Brand', color: '#6366f1' } },
                { values: { label: 'Success', color: '#10b981' } },
                { values: { label: 'Danger', color: '#ef4444' } },
            ],
        ),
    },
    {
        name: 'column-select',
        title: 'SelectColumn — inline dropdown editing',
        table: columnShowcase(
            [
                col('order', { label: 'Order' }),
                col('status', {
                    label: 'Status',
                    type: 'select-input',
                    options: {
                        pending: 'Pending',
                        paid: 'Paid',
                        shipped: 'Shipped',
                    },
                }),
            ],
            [
                { values: { order: '#1042', status: 'paid' } },
                { values: { order: '#1043', status: 'pending' } },
            ],
        ),
    },
    {
        name: 'column-toggle',
        title: 'ToggleColumn — inline boolean switch',
        table: columnShowcase(
            [
                col('article', { label: 'Article' }),
                col('published', {
                    label: 'Published',
                    type: 'toggle-input',
                    alignment: 'center',
                }),
            ],
            [
                { values: { article: 'Launch announcement', published: true } },
                { values: { article: 'Draft roadmap', published: false } },
            ],
        ),
    },
    {
        name: 'column-text-input',
        title: 'TextInputColumn — inline text editing',
        table: columnShowcase(
            [
                col('product', { label: 'Product' }),
                col('sku', {
                    label: 'SKU',
                    type: 'text-input',
                    placeholder: 'SKU-000',
                }),
            ],
            [
                { values: { product: 'Standing desk', sku: 'DSK-104' } },
                { values: { product: 'Laptop stand', sku: '' } },
            ],
        ),
    },
    {
        name: 'column-checkbox',
        title: 'CheckboxColumn — inline checkbox',
        table: columnShowcase(
            [
                col('task', { label: 'Task' }),
                col('done', {
                    label: 'Done',
                    type: 'checkbox-input',
                    alignment: 'center',
                }),
            ],
            [
                { values: { task: 'Ship the audit', done: true } },
                { values: { task: 'Write the changelog', done: false } },
            ],
        ),
    },
    {
        name: 'column-number-input',
        title: 'NumberInputColumn — steppers + currency',
        table: columnShowcase(
            [
                col('product', { label: 'Product' }),
                col('stock', {
                    label: 'Stock',
                    type: 'number-input',
                    numberConfig: {
                        min: 0,
                        max: 999,
                        step: 1,
                        decimals: 0,
                        format: null,
                        currency: null,
                    },
                }),
                col('price', {
                    label: 'Price',
                    type: 'number-input',
                    numberConfig: {
                        min: 0,
                        max: null,
                        step: 0.5,
                        decimals: 2,
                        format: 'currency',
                        currency: 'USD',
                    },
                }),
            ],
            [
                {
                    values: {
                        product: 'Standing desk',
                        stock: 12,
                        price: 349.5,
                    },
                },
                { values: { product: 'USB-C dock', stock: 3, price: 89 } },
            ],
        ),
    },
    {
        name: 'column-progress',
        title: 'ProgressColumn — value + bar with status colors',
        table: columnShowcase(
            [
                col('warehouse', { label: 'Warehouse' }),
                col('capacity', { label: 'Capacity', type: 'progress' }),
            ],
            [
                {
                    values: { warehouse: 'Berlin', capacity: 128 },
                    progress: { capacity: 32 },
                    progressColors: { capacity: 'success' },
                },
                {
                    values: { warehouse: 'Austin', capacity: 462 },
                    progress: { capacity: 92 },
                    progressColors: { capacity: 'danger' },
                },
            ],
        ),
    },
];

const wizardSteps = [
    { key: 'account', label: 'Account', icon: 'user' },
    { key: 'plan', label: 'Plan', icon: 'credit-card' },
    { key: 'done', label: 'Finish', icon: 'check' },
];

const wizardStepsWithColor = [
    { key: 'account', label: 'Account', icon: 'user', color: 'success' },
    { key: 'plan', label: 'Plan', icon: 'credit-card', color: 'info' },
    { key: 'done', label: 'Finish', icon: 'check', color: 'warning' },
];

const stepBody = (text: string) => () =>
    h('div', { class: 'py-6 text-sm text-muted-foreground' }, text);

const wizardSlots = {
    account: stepBody('Account details — name, email, password…'),
    plan: stepBody('Choose a plan that fits your team.'),
    done: stepBody("You're all set! Review and finish."),
};

// --- Form schema fixture (section → grid of fields) -------------------------
const formSchema = [
    {
        type: 'section',
        heading: 'Profile',
        description: 'Your public account information.',
        columnSpan: 'full',
        columns: 12,
        schema: [
            {
                type: 'text-input',
                name: 'name',
                label: 'Name',
                columnSpan: 6,
                inputType: 'text',
                isDisabled: false,
            },
            {
                type: 'text-input',
                name: 'email',
                label: 'Email',
                columnSpan: 6,
                inputType: 'email',
                isDisabled: false,
            },
            {
                type: 'select',
                name: 'role',
                label: 'Role',
                columnSpan: 6,
                isDisabled: false,
                options: { admin: 'Admin', editor: 'Editor', viewer: 'Viewer' },
            },
            {
                type: 'toggle',
                name: 'active',
                label: 'Active',
                columnSpan: 6,
                isDisabled: false,
            },
            {
                type: 'textarea',
                name: 'bio',
                label: 'Bio',
                columnSpan: 12,
                isDisabled: false,
            },
        ],
    },
];

const formValues = {
    name: 'Ada Lovelace',
    email: 'ada@example.com',
    role: 'editor',
    active: true,
    bio: 'Mathematician & first programmer.',
};

// --- Field help fixture (->help(), ->helpStates()) ---------------------------
const helpDefaults = {
    icon: 'help-circle',
    side: 'top',
    width: 'md',
    hover: true,
};
const formHelpSchema = [
    {
        type: 'section',
        heading: 'Subscription',
        description: 'How this plan is charged.',
        columnSpan: 'full',
        columns: 12,
        help: {
            ...helpDefaults,
            html: '<p>Only the owner can change these settings.</p>',
        },
        schema: [
            {
                type: 'toggle',
                name: 'auto_renew',
                label: 'Auto-renew',
                description: 'Charges the plan when it ends.',
                columnSpan: 12,
                isDisabled: false,
                help: {
                    ...helpDefaults,
                    title: 'Automatic renewal',
                    html: '<p>The charge goes to the <strong>saved card</strong>, one day before the plan ends.</p>',
                    on: 'It renews by itself, and we write to you 3 days before.',
                    off: 'The plan ends on its date and moves to the free one.',
                    url: 'https://example.com/help/renewals',
                },
            },
            {
                type: 'text-input',
                name: 'email',
                label: 'Billing email',
                columnSpan: 12,
                inputType: 'email',
                isDisabled: false,
                help: {
                    ...helpDefaults,
                    html: '<p>Invoices and failed payments go here.</p>',
                },
            },
        ],
    },
];

// --- Infolist fixture --------------------------------------------------------
const entry = (extra: Record<string, unknown>) => ({
    columnSpan: 1,
    openUrlInNewTab: false,
    isInline: false,
    ...extra,
});

/** A three-step form wizard persisting its step as `?step=`. */
const formWizardSchema = [
    {
        type: 'wizard',
        columnSpan: 'full',
        queryParam: 'step',
        schema: [
            {
                type: 'wizard-step',
                heading: 'Account',
                urlKey: 'account',
                columns: 12,
                schema: [
                    {
                        ...ti('email', 'Email', 12),
                        isRequired: true,
                    },
                ],
            },
            {
                type: 'wizard-step',
                heading: 'Company',
                urlKey: 'company',
                columns: 12,
                schema: [
                    {
                        ...ti('company', 'Company', 12),
                        isRequired: true,
                    },
                ],
            },
            {
                type: 'wizard-step',
                heading: 'Billing',
                urlKey: 'billing',
                columns: 12,
                schema: [ti('plan', 'Plan', 12)],
            },
        ],
    },
];

/** The guided variant as PHP sends it: cards, a condition, a step to skip. */
const guidedFormSchema = [
    {
        type: 'wizard',
        columnSpan: 'full',
        variant: 'guided',
        hasProgressLine: true,
        schema: [
            {
                type: 'wizard-step',
                heading: 'What kind of business is it?',
                description: 'We set up your catalog and reports for it.',
                urlKey: 'type',
                columns: 1,
                schema: [
                    {
                        type: 'choice-cards',
                        name: 'type',
                        columnSpan: 'full',
                        columns: 2,
                        isRequired: true,
                        options: {
                            store: 'Store',
                            services: 'Services',
                            solo: 'I work on my own',
                        },
                        optionDetails: [
                            {
                                value: 'store',
                                icon: 'store',
                                description: 'You sell products from stock',
                            },
                            {
                                value: 'services',
                                icon: 'wrench',
                                description: 'Appointments and work orders',
                            },
                            {
                                value: 'solo',
                                icon: 'user',
                                description: 'No team for now',
                            },
                        ],
                    },
                ],
            },
            {
                type: 'wizard-step',
                heading: 'Tell us about your business',
                urlKey: 'details',
                columns: 1,
                schema: [
                    { ...ti('company', 'Business name', 1), isRequired: true },
                    {
                        ...ti('email', 'Billing email', 1),
                        inputType: 'email',
                        constraints: { format: 'email' },
                    },
                ],
            },
            {
                type: 'wizard-step',
                heading: 'Who else is coming in?',
                description: 'We email them an invitation.',
                urlKey: 'team',
                columns: 1,
                isSkippable: true,
                schema: [
                    {
                        ...ti('invite', "A colleague's email", 1),
                        conditions: {
                            hidden: {
                                field: 'type',
                                operator: 'equals',
                                value: 'solo',
                            },
                        },
                    },
                ],
            },
        ],
    },
];

const guidedForm = {
    schema: guidedFormSchema,
    data: { type: null, company: '', email: '', invite: '' },
    rules: {},
    operation: 'create',
};

/** Nested Tabs entries sharing `?tab=` — a link can open both levels. */
const tabbedInfolist = {
    columns: 1,
    operation: 'view',
    schema: [
        {
            type: 'tabs',
            columnSpan: 'full',
            isInline: false,
            openUrlInNewTab: false,
            queryParam: 'tab',
            schema: [
                {
                    type: 'tab',
                    heading: 'Overview',
                    urlKey: 'overview',
                    icon: 'user',
                    columns: 2,
                    schema: [
                        {
                            type: 'text',
                            name: 'name',
                            label: 'Name',
                            state: 'Ada Lovelace',
                            columnSpan: 1,
                            isInline: false,
                            openUrlInNewTab: false,
                        },
                        {
                            type: 'text',
                            name: 'email',
                            label: 'Email',
                            state: 'ada@example.com',
                            columnSpan: 1,
                            isInline: false,
                            openUrlInNewTab: false,
                        },
                    ],
                },
                {
                    type: 'tab',
                    heading: 'Billing',
                    urlKey: 'billing',
                    icon: 'credit-card',
                    columns: 1,
                    schema: [
                        {
                            type: 'tabs',
                            columnSpan: 'full',
                            isInline: false,
                            openUrlInNewTab: false,
                            queryParam: 'tab',
                            schema: [
                                {
                                    type: 'tab',
                                    heading: 'Plan',
                                    urlKey: 'plan',
                                    columns: 1,
                                    schema: [
                                        {
                                            type: 'text',
                                            name: 'plan',
                                            label: 'Plan',
                                            state: 'Pro — yearly',
                                            columnSpan: 'full',
                                            isInline: false,
                                            openUrlInNewTab: false,
                                        },
                                    ],
                                },
                                {
                                    type: 'tab',
                                    heading: 'Address',
                                    urlKey: 'address',
                                    columns: 1,
                                    schema: [
                                        {
                                            type: 'text',
                                            name: 'street',
                                            label: 'Street',
                                            state: '12 St James Square, London',
                                            columnSpan: 'full',
                                            isInline: false,
                                            openUrlInNewTab: false,
                                        },
                                    ],
                                },
                            ],
                        },
                    ],
                },
            ],
        },
    ],
};

const infolist = {
    columns: 2,
    operation: 'view',
    schema: [
        {
            type: 'section',
            heading: 'Order #1042',
            description: 'Placed on June 18, 2026',
            columnSpan: 'full',
            columns: 2,
            openUrlInNewTab: false,
            isInline: false,
            schema: [
                entry({
                    type: 'text',
                    label: 'Customer',
                    state: 'Ada Lovelace',
                }),
                // A label taken from data (a file name) can be one long word.
                entry({
                    type: 'text',
                    label: '42YHGGBZVUfaRszU24rCH6oW7w3AuwVTq1oF9oAi.jpg',
                    state: '3.1 KB',
                }),
                entry({
                    type: 'text',
                    label: 'Email',
                    state: 'ada@example.com',
                }),
                entry({
                    type: 'text',
                    label: 'Status',
                    state: 'Paid',
                    isBadge: true,
                    color: 'success',
                }),
                entry({ type: 'text', label: 'Total', state: '$490.00' }),
                // A long unbroken link must wrap, not push a phone sideways.
                entry({
                    type: 'text',
                    label: 'Invoice',
                    state: 'https://billing.example.com/invoices/2026/06/order-1042-ada-lovelace-receipt.pdf',
                    url: 'https://billing.example.com/invoices/2026/06/order-1042-ada-lovelace-receipt.pdf',
                    openUrlInNewTab: true,
                    isCopyable: true,
                    columnSpan: 'full',
                }),
            ],
        },
    ],
};

// --- Pricing plans fixture ---------------------------------------------------
const plans = [
    {
        id: 1,
        name: 'Starter',
        slug: 'starter',
        description: 'For side projects.',
        monthlyPrice: 0,
        yearlyPrice: 0,
        features: { Projects: '3', Seats: '1' },
        highlightedFeatures: ['Projects', 'Seats'],
        isFeatured: false,
        isFree: true,
        sortOrder: 1,
    },
    {
        id: 2,
        name: 'Pro',
        slug: 'pro',
        description: 'For growing teams.',
        monthlyPrice: 29,
        yearlyPrice: 290,
        features: { Projects: 'Unlimited', Seats: '10' },
        highlightedFeatures: ['Projects', 'Seats'],
        isFeatured: true,
        isFree: false,
        sortOrder: 2,
    },
    {
        id: 3,
        name: 'Business',
        slug: 'business',
        description: 'For organizations.',
        monthlyPrice: 99,
        yearlyPrice: 990,
        features: { Projects: 'Unlimited', Seats: 'Unlimited' },
        highlightedFeatures: ['Projects', 'Seats'],
        isFeatured: false,
        isFree: false,
        sortOrder: 3,
    },
];

// --- Stats widget fixture ----------------------------------------------------
const statsWidget = {
    id: 'stats',
    type: 'stats',
    columnSpan: 12,
    sort: 0,
    title: null,
    description: null,
    data: {
        stats: [
            {
                label: 'Sales today',
                value: '$502.30',
                icon: 'dollar-sign',
                iconColor: 'info',
                description: '+12.5% vs yesterday',
                descriptionIcon: 'arrow-up',
                descriptionColor: 'success',
            },
            {
                label: 'Transactions',
                value: '3',
                icon: 'shopping-cart',
                iconColor: 'warning',
                description: '+8.3% vs yesterday',
                descriptionIcon: 'arrow-up',
                descriptionColor: 'success',
            },
            {
                label: 'Customers',
                value: '3',
                icon: 'users',
                iconColor: 'success',
                description: '+3.1% vs yesterday',
                descriptionIcon: 'arrow-up',
                descriptionColor: 'success',
            },
            {
                label: 'Products',
                value: '8',
                icon: 'package',
                iconColor: 'info',
                description: '-1.2% vs yesterday',
                descriptionIcon: 'arrow-down',
                descriptionColor: 'danger',
            },
        ],
    },
};

const statsLinkWidget = {
    id: 'stats-link',
    type: 'stats',
    columnSpan: 12,
    sort: 0,
    title: null,
    description: null,
    data: {
        stats: [
            {
                label: 'Monthly recurring revenue',
                value: '$34.1K',
                badge: '+6.1%',
                badgeColor: 'success',
                descriptionIcon: 'arrow-up',
                linkLabel: 'View more',
                linkUrl: '#',
            },
            {
                label: 'Users',
                value: '500.1K',
                badge: '+19.2%',
                badgeColor: 'success',
                descriptionIcon: 'arrow-up',
                linkLabel: 'View more',
                linkUrl: '#',
            },
            {
                label: 'User growth',
                value: '11.3%',
                badge: '-1.2%',
                badgeColor: 'danger',
                descriptionIcon: 'arrow-down',
                linkLabel: 'View more',
                linkUrl: '#',
            },
        ],
    },
};

// --- Responsive probes ---------------------------------------------------------

/** A form exercising responsive columns + spans (resize to see it reflow). */
const responsiveFormSchema = [
    {
        type: 'section',
        heading: 'Shipping details',
        description: 'Columns follow the FORM width: 1 → 2 (sm) → 3 (xl).',
        columns: { default: 1, sm: 2, xl: 3 },
        columnSpan: 'full',
        schema: [
            {
                type: 'text-input',
                name: 'street',
                label: 'Street',
                columnSpan: { default: 1, sm: 2, xl: 2 },
                inputType: 'text',
            },
            { type: 'text-input', name: 'number', label: 'Number' },
            { type: 'text-input', name: 'city', label: 'City' },
            { type: 'text-input', name: 'state', label: 'State' },
            { type: 'text-input', name: 'zip', label: 'ZIP code' },
            {
                type: 'textarea',
                name: 'notes',
                label: 'Delivery notes',
                columnSpan: 'full',
            },
        ],
    },
];

const responsiveFormValues = {
    street: '',
    number: '',
    city: '',
    state: '',
    zip: '',
    notes: '',
};

/** A table with the full toolbar: search + saved views + actions + filters + columns. */
const toolbarTable = {
    heading: 'Products',
    description: 'Search, filters, column toggle and actions in one toolbar.',
    poll: null,
    isStriped: false,
    model: 'token',
    columns: [
        col('name', { label: 'Name', isSearchable: true, isToggleable: true }),
        col('category', { label: 'Category', isToggleable: true }),
        col('status', { label: 'Status', isBadge: true, isToggleable: true }),
    ],
    filters: [
        {
            name: 'status',
            label: 'Status',
            default: null,
            type: 'select',
            options: { active: 'Active', archived: 'Archived' },
        },
        {
            name: 'in_stock',
            label: 'In stock',
            default: null,
            type: 'checkbox',
        },
    ],
    recordActions: [],
    toolbarActions: [
        {
            label: 'Create product',
            icon: 'plus',
            color: null,
            type: 'button',
            openUrlInNewTab: false,
        },
        {
            label: 'Export',
            icon: 'download',
            color: 'gray',
            type: 'button',
            openUrlInNewTab: false,
        },
    ],
    bulkActions: [],
    footerActions: [],
    records: [
        {
            name: 'Standing desk',
            category: 'Furniture',
            status: 'Active',
            _c: 'success',
        },
        {
            name: 'Laptop stand',
            category: 'Accessories',
            status: 'Active',
            _c: 'success',
        },
        {
            name: 'USB-C dock',
            category: 'Electronics',
            status: 'Archived',
            _c: 'warning',
        },
    ].map((r, i) => ({
        id: i + 1,
        values: { name: r.name, category: r.category, status: r.status },
        icons: {},
        iconColors: {},
        badgeColors: { status: r._c },
        descriptions: {},
        recordUrl: null,
        actions: [],
    })),
    isPaginated: true,
    paginationPageOptions: [10, 25],
    pagination: {
        perPage: 10,
        hasMore: false,
        currentPage: 1,
        total: 3,
        lastPage: 1,
        from: 1,
        to: 3,
    },
    state: { search: '', sort: '', direction: 'asc', filters: {}, perPage: 10 },
    queryPrefix: '',
    summaries: {},
    hasSummaries: false,
    savedViewsKey: 'App\\Models\\Product',
};

const statsSparklineWidget = {
    id: 'stats-spark',
    type: 'stats',
    columnSpan: 12,
    sort: 0,
    title: null,
    description: null,
    data: {
        stats: [
            {
                label: 'Revenue',
                value: '$48.2K',
                description: '+12.5% vs last month',
                descriptionIcon: 'trending-up',
                descriptionColor: 'success',
                chart: [12, 18, 14, 22, 26, 24, 31],
            },
            {
                label: 'Churn',
                value: '2.4%',
                description: '+0.8% vs last month',
                descriptionIcon: 'trending-down',
                descriptionColor: 'danger',
                chart: [8, 7, 9, 10, 12, 13, 14],
            },
            {
                label: 'Signups',
                value: '1,204',
                description: 'Flat vs last month',
                descriptionColor: 'gray',
                chart: [30, 31, 29, 30, 31, 30, 30],
            },
        ],
    },
};

// Four sparkline stats with long labels: in a row beside the sidebar each card
// is ~250px wide, and the label must not lose its width to the sparkline.
const statsFourSparklinesWidget = {
    ...statsSparklineWidget,
    id: 'stats-four-spark',
    data: {
        stats: [
            {
                label: 'Requests today',
                value: '12,480',
                badge: '+6.1%',
                badgeColor: 'success',
                chart: [12, 18, 14, 22, 26, 24, 31],
            },
            {
                label: 'Solicitudes de hoy',
                value: '1,204',
                chart: [8, 7, 9, 10, 12, 13, 14],
            },
            {
                label: 'Anfragen heute',
                value: '$48.2K',
                descriptionColor: 'danger',
                chart: [30, 28, 26, 25, 22, 21, 18],
            },
            { label: 'Active buckets', value: '38', icon: 'users' },
        ],
    },
};

const tableStatsFixture = [
    {
        label: 'Total books',
        value: '12,480',
        icon: 'book',
        color: 'info',
        description: 'All time',
    },
    {
        label: 'On loan',
        value: '842',
        description: '+12% vs last month',
        descriptionIcon: 'trending-up',
        descriptionColor: 'success',
        chart: [610, 640, 700, 690, 760, 842],
    },
    {
        label: 'Overdue',
        value: '34',
        description: '+5 this week',
        descriptionIcon: 'trending-up',
        descriptionColor: 'danger',
        chart: [21, 24, 22, 27, 30, 34],
        url: '#',
    },
    {
        label: 'Reservations',
        value: '128',
        icon: 'users',
        color: 'warning',
        description: 'Waiting list',
    },
];

const listWidget = {
    id: 'recent',
    type: 'list',
    columnSpan: 4,
    sort: 0,
    title: 'Recent sales',
    description: null,
    headerActions: [{ label: 'Export', url: '#', icon: 'download' }],
    data: {
        icon: 'clock',
        actionLabel: 'View all sales',
        actionUrl: '#',
        emptyState: 'No sales yet',
        items: [
            {
                title: 'V001',
                subtitle: '2 products',
                icon: 'shopping-cart',
                iconColor: 'gray',
                value: '$97.44',
                badge: 'Cash',
                badgeColor: 'success',
            },
            {
                title: 'V002',
                subtitle: '2 products · María',
                icon: 'shopping-cart',
                iconColor: 'gray',
                value: '$270.30',
                badge: 'Card',
                badgeColor: 'info',
            },
            {
                title: 'Sabritas 45g',
                subtitle: 'Low stock',
                icon: 'alert-triangle',
                iconColor: 'warning',
                progress: 20,
                value: '3',
            },
        ],
    },
};

// --- Misc fixtures -----------------------------------------------------------
const permissionFeatures = [
    {
        name: 'users',
        label: 'Users',
        abilities: [
            { name: 'users.view', label: 'View' },
            { name: 'users.create', label: 'Create' },
            { name: 'users.delete', label: 'Delete' },
        ],
    },
    {
        name: 'orders',
        label: 'Orders',
        abilities: [
            { name: 'orders.view', label: 'View' },
            { name: 'orders.refund', label: 'Refund' },
        ],
    },
];

const pageActions = [
    {
        label: 'New order',
        icon: 'plus',
        color: 'primary',
        type: 'button',
        openUrlInNewTab: false,
    },
    {
        label: 'Export',
        icon: 'download',
        color: null,
        type: 'button',
        openUrlInNewTab: false,
    },
];

const actionGroup = {
    // No label → renders as the shadcn ghost "⋮" icon trigger.
    type: 'group',
    icon: 'ellipsis-vertical',
    color: null,
    actions: [
        {
            label: 'Edit',
            icon: 'edit',
            color: null,
            type: 'button',
            openUrlInNewTab: false,
        },
        {
            label: 'Delete',
            icon: 'trash',
            color: 'danger',
            type: 'button',
            openUrlInNewTab: false,
        },
    ],
};

const invoices = [
    {
        id: 'in_1042',
        date: 'Jun 1, 2026',
        total: '$29.00',
        status: 'paid',
        url: '#',
    },
    {
        id: 'in_1010',
        date: 'May 1, 2026',
        total: '$29.00',
        status: 'paid',
        url: '#',
    },
];

// --- Plan-lock fixtures (the content a lock gates) --------------------------
const planLockField = (label: string, value: string) =>
    h('div', { class: 'space-y-1.5' }, [
        h('span', { class: 'text-xs font-semibold text-foreground' }, label),
        h(
            'div',
            {
                class: 'rounded-md border border-input bg-background px-3 py-2 text-sm text-muted-foreground',
            },
            value,
        ),
    ]);

const planLockContent = () =>
    h('div', { class: 'space-y-4' }, [
        planLockField('Webhook URL', 'https://discord.com/api/webhooks/…'),
        planLockField('Channel', '#deploys'),
    ]);

// Content with an unbreakable line, as a phone sees it: the overlay must keep
// it inside its own scroller instead of widening the page.
const planLockWideContent = () =>
    h('div', { class: 'space-y-4' }, [
        planLockField('Server URL', 'https://mcp.example.com/sse'),
        h(
            'pre',
            {
                class: 'overflow-x-auto rounded-md border border-input bg-muted p-3 text-xs',
            },
            '{"mcpServers":{"app":{"url":"https://mcp.example.com/sse?token=abc"}}}',
        ),
    ]);

const planLockNavItem = () =>
    h(
        'span',
        { class: 'flex items-center gap-2 text-sm font-medium' },
        'Discord alerts',
    );

const chartWidget = {
    id: 'chart',
    type: 'chart',
    columnSpan: 12,
    sort: 0,
    title: 'Revenue',
    description: null,
    data: {
        chartType: 'line',
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [{ label: '2026', data: [12, 19, 15, 22, 28, 26] }],
    },
};

const areaChartWidget = {
    id: 'area-chart',
    type: 'chart',
    columnSpan: 12,
    sort: 0,
    title: 'Total visitors',
    description: 'Last 6 months',
    data: {
        chartType: 'area',
        legend: true,
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [
            { label: 'Desktop', data: [12, 19, 15, 22, 28, 26] },
            { label: 'Mobile', data: [8, 11, 9, 14, 18, 16] },
        ],
    },
};

const hBarChartWidget = {
    id: 'hbar-chart',
    type: 'chart',
    columnSpan: 6,
    sort: 0,
    title: 'By category',
    description: 'Sales by product type',
    data: {
        chartType: 'horizontalBar',
        labels: ['Drinks', 'Food', 'Stationery', 'Cleaning', 'Other'],
        datasets: [{ label: 'Sales', data: [3200, 2400, 1600, 900, 600] }],
    },
};

const donutChartWidget = {
    id: 'donut-chart',
    type: 'chart',
    columnSpan: 6,
    sort: 0,
    title: 'Store visits by source',
    description: null,
    data: {
        chartType: 'doughnut',
        legend: true,
        centerValue: '10.2K',
        centerLabel: 'Visitors',
        labels: ['Direct', 'Social', 'Email', 'Referrals', 'Other'],
        datasets: [{ label: 'Visits', data: [4200, 2600, 1800, 1000, 600] }],
    },
};

const tableWidget = {
    id: 'tw',
    type: 'table',
    columnSpan: 12,
    sort: 0,
    title: 'Top products',
    description: null,
    data: {
        headers: ['Product', 'Sales'],
        rows: [
            ['Widget A', '1,204'],
            ['Widget B', '980'],
            ['Widget C', '610'],
        ],
    },
};

const customWidget = {
    id: 'cw',
    type: 'custom',
    columnSpan: 12,
    sort: 0,
    title: 'Release notes',
    description: 'Latest changes',
    data: {},
};

/**
 * Every header trigger side by side, the way a real app header mounts them —
 * the only place their shared button recipe can be checked at a glance.
 */
const HeaderControls: Component = {
    name: 'HeaderControls',
    render: () =>
        h('div', { class: 'flex items-center justify-end gap-2' }, [
            h(KinetixSpotlightTrigger),
            h(KinetixNotificationTrigger),
            h(KinetixAnnouncements),
            h(KinetixAccessibilityMenu),
            h(KinetixModeToggle),
            h(KinetixLanguageSwitcher),
        ]),
};

// Every status color on the default (soft) surface, then the other two
// surfaces and the close affordances — the contrast story is "color on the
// surface, text on the foreground tokens", which only shows side by side.
const AlertColors: Component = {
    name: 'AlertColors',
    render: () =>
        h('div', { class: 'grid gap-3' }, [
            h(KinetixAlert, {
                color: 'success',
                title: 'Changes saved',
                description: 'Your billing details were updated.',
            }),
            h(KinetixAlert, {
                color: 'info',
                title: 'Scheduled maintenance',
                description: 'Sunday 02:00–04:00 UTC. Exports will pause.',
            }),
            h(KinetixAlert, {
                color: 'warning',
                title: 'Your trial ends in 3 days',
                description: 'Add a payment method to keep your workspace.',
            }),
            h(KinetixAlert, {
                color: 'danger',
                title: 'Payment failed',
                description: 'We could not charge the card ending in 4242.',
            }),
            h(KinetixAlert, {
                color: 'gray',
                title: 'Read-only record',
                description:
                    'This invoice was finalized and can no longer change.',
            }),
        ]),
};

// Every status as a solid fill — the pairing the contrast guard checks.
const AlertSolid: Component = {
    name: 'AlertSolid',
    render: () =>
        h(
            'div',
            { class: 'grid gap-3' },
            (
                [
                    'success',
                    'info',
                    'warning',
                    'danger',
                    'primary',
                    'gray',
                ] as const
            ).map((color) =>
                h(KinetixAlert, {
                    color,
                    variant: 'solid',
                    title: `Solid ${color}`,
                    description: 'The fill carries its own text color.',
                    dismissible: color === 'danger',
                }),
            ),
        ),
};

const AlertVariants: Component = {
    name: 'AlertVariants',
    render: () =>
        h('div', { class: 'grid gap-3' }, [
            h(KinetixAlert, {
                color: 'info',
                variant: 'outline',
                title: 'Outline surface',
                description: 'Plain background, status-colored border.',
            }),
            h(KinetixAlert, {
                color: 'warning',
                variant: 'accent',
                title: 'Accent surface',
                description: 'Card background with a thick status edge.',
            }),
            h(
                KinetixAlert,
                {
                    color: 'primary',
                    title: 'Try the new dashboard',
                    description: 'Hide it for now, or never see it again.',
                    dismissible: true,
                    dismissMode: 'session',
                    dismissKey: 'gallery-new-dashboard',
                    dontShowAgain: true,
                },
                {
                    actions: () =>
                        h(
                            'button',
                            {
                                type: 'button',
                                class: 'inline-flex h-8 items-center rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground',
                            },
                            'Open it',
                        ),
                },
            ),
        ]),
};

// Import wizard fixtures. The reading-options form is the case that used to
// break: viewport breakpoints squeezed four columns into a dialog that is ~720px
// wide whatever the screen, so the labels wrapped and the row lost its baseline.
const importParseOptions = {
    delimiter: ',',
    enclosure: '"',
    skipLines: 2,
    hasHeader: true,
};

const importMappingColumns = [
    { name: 'sku', label: 'SKU', isRequired: true, guesses: [] },
    { name: 'name', label: 'Product name', isRequired: true, guesses: [] },
    { name: 'price', label: 'Unit price', isRequired: false, guesses: [] },
    { name: 'stock', label: 'Stock on hand', isRequired: false, guesses: [] },
    { name: 'barcode', label: 'Barcode', isRequired: false, guesses: [] },
    { name: 'category', label: 'Category', isRequired: false, guesses: [] },
];

// Page action bars. The header and the footer render the same actions through
// the same KinetixActionBar, so they are captured together to show the pair.
const pageAction = (over: Record<string, unknown> = {}) => ({
    name: 'act',
    label: 'Action',
    viewType: 'button',
    shouldOpenInNewTab: false,
    color: null,
    shouldClose: false,
    shouldMarkAsRead: false,
    shouldMarkAsUnread: false,
    ...over,
});

const pageHeaderActions = [
    pageAction({
        name: 'import',
        label: 'Import',
        icon: 'upload',
        color: 'gray',
    }),
    pageAction({ name: 'new', label: 'New product', icon: 'plus' }),
];

const pageFooterActions = [
    pageAction({ name: 'cancel', label: 'Cancel', color: 'gray' }),
    pageAction({ name: 'save', label: 'Save changes', icon: 'check' }),
];

// --- Grouping, deferred stats, form filters and form actions ------------------
// The toolbar table's columns over rows that actually share a bucket, so the
// grouped specimen shows real groups (the toolbar table has one row each).
const catalogRecords = (
    [
        [
            'Standing desk with an unusually long product name',
            'Furniture',
            'Active',
        ],
        ['Ergonomic chair', 'Furniture', 'Active'],
        ['Laptop stand', 'Accessories', 'Active'],
        ['Cable tray', 'Accessories', 'Archived'],
        ['USB-C dock', 'Electronics', 'Archived'],
        ['Noise cancelling headphones', 'Electronics', 'Active'],
    ] as const
).map(([name, category, status], i) => ({
    id: i + 1,
    values: { name, category, status },
    icons: {},
    iconColors: {},
    badgeColors: { status: status === 'Active' ? 'success' : 'warning' },
    descriptions: {},
    recordUrl: null,
    actions: [],
    groupKey: category,
    groupLabel: category,
}));

const catalogTable = (extra: Record<string, unknown> = {}) => ({
    ...toolbarTable,
    description: null,
    filters: [],
    toolbarActions: [],
    records: catalogRecords,
    pagination: { ...toolbarTable.pagination, total: 6, to: 6 },
    ...extra,
});

const datePicker = (name: string, label: string) => ({
    type: 'date-picker',
    name,
    label,
    columnSpan: 'full',
    isDisabled: false,
});

// Infolist entries that render other entries: a key-value map (long keys, a
// nested value) and a repeatable list laid out as a responsive grid.
const repeatableInfolist = {
    columns: 1,
    operation: 'view',
    schema: [
        entry({
            type: 'key-value',
            name: 'meta',
            label: 'Metadata',
            columnSpan: 'full',
            keyLabel: 'Key',
            valueLabel: 'Value',
            state: {
                'x-request-id-with-a-very-long-header-name':
                    '2f1c9a7e-4b7d-4a8e-9a4e-91d8f1b0c2aa',
                region: 'us-east-1',
                nested: { a: 1, b: [1, 2] },
            },
        }),
        entry({
            type: 'repeatable',
            name: 'items',
            label: 'Line items',
            columnSpan: 'full',
            gridColumns: 3,
            state: null,
            repeatableItems: [1, 2].map((n) => [
                entry({
                    type: 'text',
                    name: 'name',
                    label: 'Product',
                    state: `Product with a long name ${n}`,
                }),
                entry({
                    type: 'text',
                    name: 'status',
                    label: 'Status',
                    state: 'Shipped',
                    isBadge: true,
                    color: 'success',
                }),
                entry({
                    type: 'icon',
                    name: 'flag',
                    label: 'Flag',
                    state: 'check',
                    icon: 'check-circle',
                    color: 'success',
                }),
                entry({
                    type: 'color',
                    name: 'swatch',
                    label: 'Color',
                    state: '#6366f1',
                }),
            ]),
        }),
    ],
};

/**
 * The member list of an app with custom member fields: the provisioning form
 * carries them, and each row edits through the Edit member dialog. Flips the
 * http stub's flag while mounted so the plain `member-list` specimen is
 * untouched.
 */
const MemberListWithFieldsSpecimen = defineComponent({
    name: 'MemberListWithFieldsSpecimen',
    setup() {
        const flags = globalThis as { __kinetixMemberFields?: boolean };

        flags.__kinetixMemberFields = true;
        onBeforeUnmount(() => {
            flags.__kinetixMemberFields = false;
        });

        return () => h(KinetixMemberList);
    },
});

/**
 * The preferences matrix of an app with a mandatory type: its mail and in-app
 * switches render on and locked, with the reason beside the type. Flips the
 * http stub's flag while mounted so the plain `notification-preferences`
 * specimen is untouched.
 */
const NotificationPreferencesMandatorySpecimen = defineComponent({
    name: 'NotificationPreferencesMandatorySpecimen',
    setup() {
        const flags = globalThis as { __kinetixPrefsMandatory?: boolean };

        flags.__kinetixPrefsMandatory = true;
        onBeforeUnmount(() => {
            flags.__kinetixPrefsMandatory = false;
        });

        return () => h(KinetixNotificationPreferences);
    },
});

const generatorField = (
    name: string,
    label: string,
    generatorConfig: Record<string, unknown>,
) => ({
    type: 'generator-input',
    name,
    label,
    columnSpan: 'full',
    isDisabled: false,
    generatorConfig,
});

/** A form whose tour targets sit in closed tabs and a later wizard step. */
const TourRevealPage = defineComponent({
    name: 'TourRevealPage',
    setup() {
        const field = (name: string, label: string, extra = {}) => ({
            type: 'text-input',
            name,
            label,
            columnSpan: 12,
            ...extra,
        });
        const tab = (heading: string, urlKey: string, schema: unknown[]) => ({
            type: 'tab',
            heading,
            urlKey,
            columns: 12,
            schema,
        });
        const schema = [
            {
                type: 'tabs',
                columnSpan: 'full',
                queryParam: null,
                schema: [
                    tab('General', 'general', [field('name', 'Name')]),
                    tab('Employment', 'employment', [
                        {
                            type: 'tabs',
                            columnSpan: 'full',
                            queryParam: null,
                            schema: [
                                tab('Contract', 'contract', [
                                    field('department_id', 'Department'),
                                ]),
                                tab('Payroll', 'payroll', [
                                    field('salary', 'Salary'),
                                ]),
                            ],
                        },
                    ]),
                ],
            },
            {
                type: 'wizard',
                columnSpan: 'full',
                queryParam: null,
                schema: [
                    {
                        type: 'wizard-step',
                        heading: 'Account',
                        urlKey: 'account',
                        columns: 12,
                        schema: [field('email', 'Email', { isRequired: true })],
                    },
                    {
                        type: 'wizard-step',
                        heading: 'Company',
                        urlKey: 'company',
                        columns: 12,
                        schema: [field('company', 'Company')],
                    },
                ],
            },
        ];
        const tours = useKinetixToursStore();

        return () =>
            h('div', { class: 'flex flex-col gap-6' }, [
                h(
                    'button',
                    {
                        type: 'button',
                        class: 'self-start rounded-md border px-3 py-1.5 text-sm',
                        onClick: () => tours.start('gallery-reveal'),
                    },
                    'Start tour',
                ),
                h(KinetixFormSchema, { schema, values: {}, errors: {} }),
                h(KinetixTours),
            ]);
    },
});

/** A page header whose actions a tour points at, with the replay trigger. */
const TourPage = defineComponent({
    name: 'TourPage',
    setup() {
        const action = (name: string, label: string, icon: string) => ({
            name,
            label,
            icon,
            viewType: 'button',
            color: name === 'create' ? 'primary' : 'gray',
            shouldOpenInNewTab: false,
            shouldClose: false,
            shouldMarkAsRead: false,
            shouldMarkAsUnread: false,
        });

        return () =>
            h('div', { class: 'flex flex-col gap-4' }, [
                h(
                    KinetixPageHeader,
                    {
                        heading: 'Employees',
                        actions: [
                            action('import', 'Import', 'upload'),
                            action('create', 'New employee', 'plus'),
                        ],
                    },
                    {
                        default: () =>
                            h(KinetixTourTrigger, { iconOnly: true }),
                    },
                ),
                h(KinetixTourTrigger, { variant: 'outline' }),
                h(KinetixTours),
            ]);
    },
});

/** AddressPicker in locations mode, holding its own value so the chain reacts. */
const AddressLocationsDemo = defineComponent({
    name: 'AddressLocationsDemo',
    setup() {
        const value = ref<Record<string, string | null>>({
            line1: 'Av. Vallarta 1020',
            country: 'MX',
            stateId: '14',
            state: 'Jalisco',
            cityId: '1403',
            city: 'Zapopan',
        });

        return () =>
            h(KinetixAddressPicker, {
                value: value.value,
                fields: ['line1', 'country', 'state', 'city', 'postalCode'],
                required: ['line1', 'country', 'state', 'city'],
                countries: { MX: 'Mexico', MC: 'Monaco', US: 'United States' },
                locationsToken: 'gallery-locations',
                'onUpdate:value': (next: Record<string, string | null>) => {
                    value.value = next;
                },
            });
    },
});

/** AddressPicker addressing by postal code: the code fills state, city and colonia. */
const AddressPostalCodeDemo = defineComponent({
    name: 'AddressPostalCodeDemo',
    setup() {
        const value = ref<Record<string, string | null>>({
            country: 'MX',
            postalCode: '44160',
            stateId: '14',
            state: 'Jalisco',
            cityId: '1401',
            city: 'Guadalajara',
            neighborhoodId: '44160-2',
            neighborhood: 'Arcos Vallarta',
            line1: 'Av. Chapultepec 15',
        });

        return () =>
            h(KinetixAddressPicker, {
                value: value.value,
                fields: [
                    'country',
                    'postalCode',
                    'state',
                    'city',
                    'neighborhood',
                    'line1',
                ],
                required: ['postalCode', 'neighborhood', 'line1'],
                countries: { MX: 'Mexico' },
                locationsToken: 'gallery-locations',
                neighborhoods: true,
                postalCodeLookup: true,
                'onUpdate:value': (next: Record<string, string | null>) => {
                    value.value = next;
                },
            });
    },
});

/** The import dialog with a button that opens it, as ImportAction does. */
const ImporterLauncher = defineComponent({
    name: 'ImporterLauncher',
    setup() {
        const open = () =>
            window.dispatchEvent(
                new CustomEvent('kinetix:open-importer', {
                    detail: {
                        importer: 'gallery-importer',
                        template: 'employees.csv',
                        settings: { layout: 'auto', fullscreenThreshold: 12 },
                    },
                }),
            );

        return () =>
            h('div', [
                h(
                    'button',
                    {
                        type: 'button',
                        class: 'rounded-md border px-3 py-1.5 text-sm',
                        onClick: open,
                    },
                    'Import employees',
                ),
                h(KinetixImportModal),
            ]);
    },
});

// Settings layout: a business's configuration sections around its first form.
const settingsSections = [
    { title: 'Business', href: '/acme/settings', icon: 'store', active: true },
    { title: 'Users', href: '/acme/settings/users', icon: 'users' },
    { title: 'Roles', href: '/acme/settings/roles', icon: 'shield' },
    { title: 'Branches', href: '/acme/settings/branches', icon: 'building-2' },
    { title: 'Invoicing', href: '/acme/settings/invoicing', icon: 'receipt' },
    { title: 'Billing', href: '/acme/settings/billing', icon: 'credit-card' },
    { title: 'Mail templates', href: '/acme/settings/mail', icon: 'mail' },
    { title: 'Activity', href: '/acme/settings/activity', icon: 'activity' },
];

const settingsForm = () =>
    h(KinetixFormSchema, {
        schema: [
            {
                type: 'section',
                heading: 'Business details',
                description: 'How your business appears to customers.',
                columnSpan: 'full',
                columns: 12,
                schema: [
                    ti('legal_name', 'Legal name', 12),
                    ti('trade_name', 'Trade name', 6),
                    ti('tax_id', 'Tax ID', 6),
                    ti('email', 'Contact email', 6),
                    ti('phone', 'Phone', 6),
                ],
            },
        ],
        values: {
            legal_name: 'Acme Coffee Roasters LLC',
            trade_name: 'Acme Coffee',
            tax_id: 'ACR-201904-K3',
            email: 'hello@acme.test',
            phone: '+1 415 555 0134',
        },
        errors: {},
    });

const settingsLayout = {
    title: 'Configuration',
    description: 'Your business, its people and how it works.',
    items: settingsSections,
};

export const specimens: Specimen[] = [
    {
        name: 'settings-layout',
        title: 'Settings layout — sections beside the content',
        component: KinetixSettingsLayout,
        width: 1080,
        props: settingsLayout,
        slots: { default: settingsForm },
    },
    {
        name: 'settings-layout-tabs',
        title: 'Settings layout — sections as tabs',
        component: KinetixSettingsLayout,
        width: 1080,
        props: { ...settingsLayout, variant: 'tabs' },
        slots: { default: settingsForm },
    },
    {
        name: 'settings-layout-phone',
        title: 'Settings layout — on a phone',
        component: KinetixSettingsLayout,
        width: 375,
        height: 760,
        fullPage: true,
        props: settingsLayout,
        slots: { default: settingsForm },
    },
    {
        name: 'page-footer',
        title: 'Page footer — action bar',
        component: KinetixPageFooter,
        frame: 'card',
        width: 720,
        props: { actions: pageFooterActions },
        slots: { 'before-actions': () => 'All changes saved' },
    },
    {
        name: 'page-footer-sticky',
        title: 'Page footer — sticky',
        component: KinetixPageFooter,
        frame: 'card',
        width: 720,
        props: { actions: pageFooterActions, sticky: true },
    },
    {
        name: 'page-header-actions',
        title: 'Page header — actions',
        component: KinetixPageHeader,
        frame: 'card',
        width: 720,
        props: {
            heading: 'Products',
            description: 'Everything you sell, in one place.',
            actions: pageHeaderActions,
        },
    },
    {
        name: 'importer-options',
        title: 'Import — reading options (expanded)',
        component: ImporterOptions,
        frame: 'card',
        // The width of the default import dialog, which is what the field grid
        // has to lay itself out in — not the viewport's.
        width: 720,
        props: { options: importParseOptions, canApply: true, expanded: true },
    },
    {
        name: 'importer-options-collapsed',
        title: 'Import — reading options (collapsed)',
        component: ImporterOptions,
        frame: 'card',
        width: 720,
        props: { options: importParseOptions },
    },
    {
        name: 'importer-mapping',
        title: 'Import — column mapping',
        component: ImporterMapping,
        frame: 'card',
        width: 720,
        props: {
            columns: importMappingColumns,
            headers: [
                'sku',
                'product_name',
                'price',
                'stock',
                'barcode',
                'category',
                'notes',
            ],
            mapping: {
                sku: 0,
                name: 1,
                price: 2,
                stock: 3,
                barcode: 4,
                category: null,
            },
            isExactMatch: false,
            unusedHeaders: ['notes'],
            missingRequired: [],
        },
    },
    {
        name: 'importer-mode',
        title: 'Import — what to do with existing records (Replace chosen)',
        component: ImporterMode,
        frame: 'card',
        width: 720,
        props: {
            value: 'replace',
            modes: [
                {
                    value: 'create',
                    label: 'Only add new records',
                    description:
                        'Every row creates a record. Rows that match an existing record are skipped.',
                    destructive: false,
                },
                {
                    value: 'upsert',
                    label: 'Update and add',
                    description:
                        'Rows that match an existing record update it; the rest are added.',
                    destructive: false,
                },
                {
                    value: 'update',
                    label: 'Only update',
                    description:
                        'Rows update the record they match. Rows that match nothing are skipped.',
                    destructive: false,
                },
                {
                    value: 'replace',
                    label: 'Replace the current list',
                    description:
                        'Rows update or add records, and every active record missing from the file is deactivated.',
                    destructive: true,
                },
            ],
        },
    },
    {
        name: 'wizard-stepper',
        title: 'Wizard — stepper',
        component: KinetixWizard,
        frame: 'card',
        width: 640,
        props: { steps: wizardSteps, variant: 'stepper', step: 1 },
        slots: wizardSlots,
    },
    {
        name: 'wizard-stepper-vertical',
        title: 'Wizard — stepper (vertical)',
        component: KinetixWizard,
        frame: 'card',
        width: 640,
        props: {
            steps: wizardSteps,
            variant: 'stepper',
            orientation: 'vertical',
            step: 1,
        },
        slots: wizardSlots,
    },
    {
        name: 'wizard-default',
        title: 'Wizard — default',
        component: KinetixWizard,
        frame: 'card',
        width: 640,
        props: { steps: wizardSteps, variant: 'default', step: 1 },
        slots: wizardSlots,
    },
    {
        name: 'wizard-gradient',
        title: 'Wizard — gradient',
        component: KinetixWizard,
        frame: 'card',
        width: 640,
        props: { steps: wizardSteps, variant: 'gradient', step: 1 },
        slots: wizardSlots,
    },
    {
        name: 'wizard-panels',
        title: 'Wizard — panels',
        component: KinetixWizard,
        frame: 'card',
        width: 640,
        props: { steps: wizardSteps, variant: 'panels', step: 0 },
        slots: wizardSlots,
    },
    {
        name: 'wizard-compact',
        title: 'Wizard — compact (full-width off)',
        component: KinetixWizard,
        frame: 'card',
        width: 640,
        props: {
            steps: wizardSteps,
            variant: 'stepper',
            fullWidth: false,
            step: 1,
        },
        slots: wizardSlots,
    },
    {
        name: 'wizard-simple',
        title: 'Wizard — simple',
        component: KinetixWizard,
        frame: 'card',
        width: 640,
        props: { steps: wizardSteps, variant: 'simple', step: 1 },
        slots: wizardSlots,
    },
    {
        name: 'wizard-vertical-rail',
        title: 'Wizard — vertical (left rail)',
        component: KinetixWizard,
        frame: 'card',
        width: 640,
        props: { steps: wizardSteps, variant: 'vertical', step: 1 },
        slots: wizardSlots,
    },
    {
        name: 'wizard-stacked',
        title: 'Wizard — stepper (stacked step layout)',
        component: KinetixWizard,
        frame: 'card',
        width: 640,
        props: {
            steps: wizardSteps,
            variant: 'stepper',
            stepLayout: 'stacked',
            step: 1,
        },
        slots: wizardSlots,
    },
    {
        name: 'wizard-tooltip',
        title: 'Wizard — stepper (tooltip step layout)',
        component: KinetixWizard,
        frame: 'card',
        width: 640,
        props: {
            steps: wizardSteps,
            variant: 'stepper',
            stepLayout: 'tooltip',
            step: 1,
        },
        slots: wizardSlots,
    },
    {
        name: 'wizard-step-colors',
        title: 'Wizard — per-step colors',
        component: KinetixWizard,
        frame: 'card',
        width: 640,
        props: { steps: wizardStepsWithColor, variant: 'stepper', step: 2 },
        slots: wizardSlots,
    },
    {
        name: 'wizard-guided',
        title: 'Wizard — guided, in its setup page',
        component: GuidedSetupPage,
        frame: 'page',
        fullPage: true,
        width: 1040,
        height: 700,
        props: { filled: true },
    },
    {
        name: 'wizard-guided-full',
        title: 'Wizard — guided, full page with the content on a card',
        component: GuidedSetupPage,
        frame: 'page',
        fullPage: true,
        width: 1280,
        height: 700,
        props: {
            filled: true,
            layout: 'full',
            width: 'lg',
            columns: 4,
        },
    },
    {
        name: 'wizard-guided-review',
        title: 'Wizard — guided, the review',
        component: GuidedSetupPage,
        frame: 'page',
        fullPage: true,
        width: 1040,
        height: 720,
        props: { filled: true, startAt: 4 },
    },
    {
        name: 'wizard-guided-form',
        title: 'Wizard — guided, as a form layout',
        component: KinetixSetupPage,
        frame: 'page',
        fullPage: true,
        width: 1040,
        height: 700,
        props: { title: 'Set up your company' },
        slots: {
            default: () =>
                h(KinetixForm, {
                    form: guidedForm,
                    onSubmit: (values: Record<string, unknown>) => {
                        document.body.dataset.submitted =
                            JSON.stringify(values);
                    },
                }),
        },
    },
    {
        name: 'choice-cards',
        title: 'Choice cards',
        component: KinetixChoiceCards,
        frame: 'card',
        width: 640,
        props: {
            label: 'Plan',
            value: 'team',
            options: { solo: 'Solo', team: 'Team', company: 'Company' },
            columns: 3,
            details: [
                {
                    value: 'solo',
                    icon: 'user',
                    description: 'One person, one inbox',
                },
                {
                    value: 'team',
                    icon: 'users',
                    description: 'Up to ten people',
                },
                {
                    value: 'company',
                    icon: 'building',
                    description: 'Roles and several teams',
                },
            ],
        },
    },
    {
        name: 'empty-state',
        title: 'Empty state',
        component: KinetixEmptyState,
        width: 520,
        props: {
            icon: 'user',
            title: 'No members yet',
            description:
                'Invite a teammate to start collaborating on this project.',
        },
    },
    {
        name: 'help-center',
        title: 'Help Center — localized index',
        component: KinetixHelpCenter,
        width: 880,
    },
    {
        name: 'api-reference',
        title: 'API reference — endpoints of a resource',
        component: KinetixDocs,
        width: 1400,
        props: {
            docs: apiReferenceDocs(
                'products',
                'Products',
                apiReference.products,
            ),
        },
    },
    {
        name: 'api-reference-landing',
        title: 'API reference — landing page',
        component: KinetixDocs,
        width: 1400,
        props: {
            docs: apiReferenceDocs('', 'Acme API', apiReference.landing),
        },
    },
    {
        name: 'docs-page',
        title: 'Docs page — sections, navigation, on this page',
        component: KinetixDocs,
        width: 1280,
        props: {
            docs: {
                sections: [
                    {
                        key: 'guide',
                        title: 'Guide',
                        url: '/docs/guide',
                        active: true,
                    },
                    {
                        key: 'api',
                        title: 'API reference',
                        url: '/docs/api',
                        active: false,
                    },
                    {
                        key: 'cli',
                        title: 'Command-line interface',
                        url: '/docs/cli',
                        active: false,
                    },
                ],
                section: { key: 'guide', title: 'Guide' },
                navigation: [
                    {
                        title: '',
                        pages: [
                            {
                                title: 'Overview',
                                url: '/docs/guide',
                                active: false,
                            },
                        ],
                    },
                    {
                        title: 'Basics',
                        pages: [
                            {
                                title: 'Install',
                                url: '/docs/guide/install',
                                active: true,
                            },
                            {
                                title: 'Authenticate every request with a personal token',
                                url: '/docs/guide/tokens',
                                active: false,
                            },
                        ],
                    },
                ],
                page: {
                    slug: 'install',
                    title: 'Install',
                    description:
                        'Get the CLI running and make your first request.',
                    group: 'Basics',
                    html: markdownSample,
                    toc: [],
                    locale: 'en',
                    fallback: true,
                    updatedAt: '2026-10-15T10:00:00+00:00',
                    editUrl:
                        'https://code.example/edit/main/resources/docs/en/guide/01-install.md',
                },
                previous: { title: 'Overview', url: '/docs/guide' },
                next: {
                    title: 'Authenticate every request with a personal token',
                    url: '/docs/guide/tokens',
                },
                searchUrl: '/docs/search.json',
                meta: { title: 'Install · Guide', description: '', url: '' },
            },
        },
    },
    {
        name: 'markdown-content',
        title: 'Markdown content — callouts, code group, table',
        component: KinetixMarkdownContent,
        width: 760,
        props: { html: markdownSample, as: 'article' },
    },
    {
        name: 'lightbox-thumbnails',
        title: 'Lightbox — gallery thumbnails',
        component: LightboxSpecimen,
        width: 760,
        frame: 'card',
    },
    {
        name: 'lightbox-open',
        title: 'Lightbox — open gallery (toolbar, arrows, thumbnails)',
        component: LightboxSpecimen,
        width: 760,
        height: 640,
        openSelector: 'button[data-kinetix-lightbox="specimen"]',
    },
    {
        name: 'help-article-language',
        title: 'Help article — untranslated notice + language chips',
        component: KinetixHelpArticle,
        width: 760,
        props: { slug: '02-products' },
    },
    {
        name: 'onboarding-checklist',
        title: 'Onboarding checklist',
        component: KinetixOnboardingChecklist,
        width: 560,
    },
    {
        name: 'onboarding-checklist-sidebar',
        title: 'Onboarding checklist — sidebar variant',
        component: OnboardingSidebarShowcase,
        width: 300,
    },
    {
        name: 'onboarding-checklist-sidebar-collapsed',
        title: 'Onboarding checklist — expanded vs. icon-collapsed rail',
        component: OnboardingSidebarCollapsedShowcase,
        width: 420,
    },
    {
        name: 'form-schema',
        title: 'Form (section + fields)',
        component: KinetixFormSchema,
        width: 700,
        props: { schema: formSchema, values: formValues, errors: {} },
    },
    {
        name: 'form-help',
        title: 'Form (help beside the labels)',
        component: KinetixFormSchema,
        width: 480,
        props: {
            schema: formHelpSchema,
            values: { auto_renew: true, email: 'ada@example.com' },
            errors: {},
        },
    },
    {
        name: 'infolist',
        title: 'Infolist',
        component: KinetixInfolist,
        width: 640,
        props: { infolist },
    },
    {
        name: 'pricing-table',
        title: 'Pricing table',
        component: KinetixPricingTable,
        width: 880,
        props: {
            plans,
            currentPlanSlug: 'starter',
            cycle: 'monthly',
            currencySymbol: '$',
        },
    },
    {
        name: 'pricing-table-compact',
        title: 'Pricing table — long feature lists, closed at first',
        component: KinetixPricingTable,
        width: 880,
        props: {
            plans: plans.map((plan, index) => ({
                ...plan,
                features: { sso: index > 0, audit: index > 1, api: true },
                highlightedFeatures: [
                    'Unlimited projects',
                    'Priority support',
                    'Custom reports',
                    'Two-factor sign-in',
                    'Saved views',
                    'Import and export',
                    'Webhooks',
                ].slice(0, index === 0 ? 3 : 7),
            })),
            featureLabels: {
                api: 'API access',
                sso: 'SSO',
                audit: 'Audit log',
            },
            currentPlanSlug: 'starter',
            visibleFeatures: 4,
            currencySymbol: '$',
        },
    },
    {
        name: 'trial-notice',
        title: 'Trial notice — days and no card',
        component: KinetixTrialNotice,
        width: 880,
        props: { plans: plans.map((plan) => ({ ...plan, trialDays: 15 })) },
    },
    {
        name: 'pricing-table-trial',
        title: 'Pricing table — recommended plan, no-card trial',
        component: KinetixPricingTable,
        width: 880,
        props: {
            plans: plans.map((plan) => ({ ...plan, trialDays: 15 })),
            recommendedSlug: 'business',
            trialAvailable: true,
            showCycleToggle: true,
            cycle: 'monthly',
            currencySymbol: '$',
        },
    },
    {
        name: 'pricing-table-trialing',
        title: 'Pricing table — during the no-card trial',
        component: KinetixPricingTable,
        width: 880,
        props: {
            plans,
            currentPlanSlug: 'pro',
            trialPlanSlug: 'pro',
            cycle: 'monthly',
            currencySymbol: '$',
        },
    },
    {
        name: 'stats-widget',
        title: 'Stats overview widget',
        component: KinetixStatsOverviewWidget,
        width: 980,
        props: { widget: statsWidget },
    },
    {
        name: 'stats-sparkline',
        title: 'Stats overview — trend sparklines',
        component: KinetixStatsOverviewWidget,
        width: 980,
        props: { widget: statsSparklineWidget },
    },
    {
        name: 'stats-sparkline-four',
        title: 'Stats overview — four cards beside a sidebar',
        component: KinetixStatsOverviewWidget,
        width: 1136,
        props: { widget: statsFourSparklinesWidget },
    },
    {
        name: 'table-stats',
        title: 'Table stats — KPI cards with trends',
        component: KinetixTableStats,
        width: 980,
        props: { stats: tableStatsFixture },
    },
    {
        name: 'table-toolbar',
        title: 'Table — full toolbar (search/actions/filters/columns)',
        component: KinetixTable,
        width: 960,
        props: { table: toolbarTable },
    },
    {
        name: 'form-responsive',
        title: 'Form — responsive columns & spans',
        component: KinetixFormSchema,
        width: 960,
        props: {
            schema: responsiveFormSchema,
            values: responsiveFormValues,
            errors: {},
        },
    },
    {
        name: 'resource-create-page',
        title: 'Resource — scaffolded Create page',
        component: ResourceCreatePage,
        width: 1100,
        props: {
            form: {
                schema: responsiveFormSchema,
                data: responsiveFormValues,
                rules: {},
                operation: 'create',
            },
        },
    },
    {
        name: 'resource-show-page',
        title: 'Resource — scaffolded Show page',
        component: ResourceShowPage,
        width: 1100,
        props: {
            infolist,
            recordReference: {
                visible: '6PZW',
                position: 'end',
                label: 'Post',
                copy: 'Post: 01JD8XKQ4M7T2R9VBN3C5H6PZW',
            },
            actions: [
                {
                    name: 'edit',
                    label: 'Edit',
                    icon: 'edit',
                    color: 'gray',
                    viewType: 'button',
                    shouldOpenInNewTab: false,
                    shouldClose: false,
                    shouldMarkAsRead: false,
                    shouldMarkAsUnread: false,
                    requiresConfirmation: false,
                },
                {
                    name: 'delete',
                    label: 'Delete',
                    icon: 'trash',
                    color: 'danger',
                    viewType: 'button',
                    shouldOpenInNewTab: false,
                    shouldClose: false,
                    shouldMarkAsRead: false,
                    shouldMarkAsUnread: false,
                    requiresConfirmation: true,
                },
            ],
        },
    },
    {
        name: 'stats-link-widget',
        title: 'Stat cards — badge + View more link',
        component: KinetixStatsOverviewWidget,
        width: 760,
        props: { widget: statsLinkWidget },
    },
    {
        name: 'list-widget',
        title: 'List widget (feed / alerts)',
        component: KinetixListWidget,
        width: 380,
        props: { widget: listWidget },
    },
    {
        name: 'rating-widget',
        title: 'Rating widget (reviews breakdown)',
        component: KinetixRatingWidget,
        frame: 'card',
        width: 460,
        props: {
            widget: {
                id: 'reviews',
                type: 'rating',
                columnSpan: 6,
                sort: 0,
                title: 'Customer reviews',
                description: 'Based on 5,500 verified purchases',
                data: {
                    average: 4.5,
                    total: 5500,
                    max: 5,
                    breakdown: [
                        { level: 5, count: 4000, pct: 100 },
                        { level: 4, count: 2100, pct: 53 },
                        { level: 3, count: 800, pct: 20 },
                        { level: 2, count: 631, pct: 16 },
                        { level: 1, count: 344, pct: 9 },
                    ],
                },
            },
        },
    },
    {
        name: 'range-calendar',
        title: 'Date range calendar',
        component: KinetixRangeCalendar,
        frame: 'card',
        width: 560,
        props: {
            value: { from: '2026-06-10', to: '2026-06-18' },
            numberOfMonths: 1,
        },
    },
    {
        name: 'time-picker',
        title: 'Time picker (open)',
        component: KinetixTimePicker,
        width: 360,
        openSelector: '#specimen button',
        props: { value: '14:30', minuteStep: 15 },
    },
    {
        name: 'datetime-picker',
        title: 'Date-time picker (open)',
        component: KinetixDateTimePicker,
        width: 760,
        openSelector: '#specimen button',
        props: { value: '2026-06-15T14:30', minuteStep: 30 },
    },
    {
        name: 'typed-date-picker',
        title: 'Typed date picker (open)',
        component: KinetixDatePicker,
        width: 340,
        openSelector: '#specimen button',
        props: {
            id: 'born_on',
            typed: true,
            inputFormat: 'dd/mm/yyyy',
            value: '2026-06-15',
        },
    },
    {
        name: 'typed-datetime-picker',
        title: 'Typed date-time picker, 12-hour',
        component: KinetixDateTimePicker,
        width: 360,
        props: {
            typed: true,
            hour12: true,
            locale: 'en-US',
            value: '2026-06-15T19:05',
        },
    },
    {
        name: 'month-picker',
        title: 'Month picker (open)',
        component: KinetixMonthPicker,
        width: 340,
        openSelector: '#specimen button',
        props: { value: '2026-06' },
    },
    {
        name: 'year-picker',
        title: 'Year picker (open)',
        component: KinetixYearPicker,
        width: 340,
        openSelector: '#specimen button',
        props: { value: '2026' },
    },
    {
        name: 'week-picker',
        title: 'Week picker (open)',
        component: KinetixWeekPicker,
        width: 420,
        openSelector: '#specimen button',
        props: { value: '2026-W25' },
    },
    {
        name: 'date-range-picker',
        title: 'Date range picker (open)',
        component: KinetixDateRangePicker,
        width: 460,
        openSelector: '#specimen button',
        props: { value: { from: '2026-06-10', to: '2026-06-18' } },
    },
    {
        name: 'address-picker',
        title: 'Address picker',
        component: KinetixAddressPicker,
        frame: 'card',
        width: 560,
        props: {
            value: {
                line1: '1600 Amphitheatre Pkwy',
                city: 'Mountain View',
                state: 'California',
                postalCode: '94043',
                country: 'US',
            },
            countries: {
                US: 'United States',
                MX: 'Mexico',
                PT: 'Portugal',
                FR: 'France',
            },
        },
    },

    {
        name: 'address-picker-locations',
        title: 'Address picker — country → state → city (locations mode)',
        component: AddressLocationsDemo,
        frame: 'card',
        width: 560,
    },
    {
        name: 'address-picker-postal-code',
        title: 'Address picker — postal code first (state, city and neighborhood)',
        component: AddressPostalCodeDemo,
        frame: 'card',
        width: 560,
    },

    // --- Form layouts ----------------------------------------------------------
    {
        name: 'layout-grid',
        title: 'Grid layout',
        component: KinetixFormSchema,
        frame: 'card',
        width: 640,
        props: { schema: layouts.grid, values: layoutValues, errors: {} },
    },
    {
        name: 'layout-fieldset',
        title: 'Fieldset layout',
        component: KinetixFormSchema,
        frame: 'card',
        width: 560,
        props: { schema: layouts.fieldset, values: layoutValues, errors: {} },
    },
    {
        name: 'layout-tabs',
        title: 'Tabs layout',
        component: KinetixFormSchema,
        frame: 'card',
        width: 560,
        props: { schema: layouts.tabs, values: layoutValues, errors: {} },
    },
    {
        name: 'layout-split',
        title: 'Split layout',
        component: KinetixFormSchema,
        frame: 'card',
        width: 560,
        props: { schema: layouts.split, values: layoutValues, errors: {} },
    },
    {
        name: 'layout-placeholder',
        title: 'Placeholder',
        component: KinetixFormSchema,
        frame: 'card',
        width: 520,
        props: {
            schema: layouts.placeholder,
            values: layoutValues,
            errors: {},
        },
    },
    {
        name: 'file-upload',
        title: 'File upload',
        component: KinetixFileUpload,
        frame: 'card',
        width: 560,
        props: { uploadToken: 'preview-token', isImage: true },
    },
    {
        name: 'token-manager',
        title: 'API token manager',
        component: KinetixTokenManager,
        width: 720,
    },
    {
        name: 'token-manager-mobile',
        title: 'API token manager (mobile)',
        component: KinetixTokenManager,
        width: 360,
    },
    {
        name: 'connected-accounts',
        title: 'Connected accounts',
        component: KinetixConnectedAccounts,
        frame: 'card',
        width: 620,
    },
    {
        name: 'sessions',
        title: 'Browser sessions',
        component: KinetixSessions,
        frame: 'card',
        width: 620,
    },
    {
        name: 'social-buttons',
        title: 'Social auth buttons',
        component: SocialButtonsShowcase,
        frame: 'card',
        width: 360,
    },
    {
        name: 'rich-editor-basic',
        title: 'Rich editor (basic)',
        component: KinetixRichEditor,
        frame: 'card',
        width: 560,
        props: {
            editor: 'basic',
            value: '<h2>Release notes</h2><p>A <strong>rich</strong> text field with a <em>zero-dependency</em> toolbar.</p><ul><li>Bold &amp; italic</li><li>Lists &amp; links</li></ul>',
        },
    },
    {
        name: 'rich-editor-tiptap',
        title: 'Rich editor (Tiptap)',
        component: KinetixRichEditor,
        frame: 'card',
        width: 560,
        props: {
            editor: 'tiptap',
            value: '<h2>Tiptap</h2><p>The headless WYSIWYG, styled with your shadcn tokens.</p><blockquote>Loaded lazily — an optional dependency.</blockquote>',
        },
    },
    {
        name: 'rich-editor-markdown',
        title: 'Rich editor (Markdown)',
        component: KinetixRichEditor,
        frame: 'card',
        width: 560,
        props: {
            editor: 'markdown',
            value: '# Markdown\n\nWrite in **Markdown** with a live *preview*.\n\n- Zero dependencies\n- Stores the raw source',
        },
    },
    {
        name: 'business-hours',
        title: 'Business hours (two ranges on Monday)',
        component: KinetixBusinessHours,
        frame: 'card',
        width: 640,
        props: {
            value: {
                monday: {
                    enabled: true,
                    ranges: [
                        { start: '09:00', end: '13:00' },
                        { start: '15:00', end: '19:00' },
                    ],
                },
                tuesday: {
                    enabled: true,
                    ranges: [{ start: '09:00', end: '17:00' }],
                },
            },
        },
    },
    {
        name: 'number-field',
        title: 'Number field (decimal · percent · currency)',
        component: NumberFieldShowcase,
        frame: 'card',
        width: 320,
    },
    {
        name: 'input-fields',
        title: 'Slider · Rating · PIN',
        component: InputFieldsShowcase,
        frame: 'card',
        width: 420,
    },
    {
        name: 'slug-signature',
        title: 'Slug input · Signature pad',
        component: SlugSignatureShowcase,
        frame: 'card',
        width: 420,
    },
    {
        name: 'phone-input',
        title: 'Phone input (international)',
        component: KinetixPhoneInput,
        frame: 'card',
        width: 480,
        props: {
            value: '+5215512345678',
            config: {
                defaultCountry: 'MX',
                countries: [
                    { code: 'US', name: 'United States', dial: '1' },
                    { code: 'MX', name: 'Mexico', dial: '52' },
                    { code: 'GB', name: 'United Kingdom', dial: '44' },
                    { code: 'ES', name: 'Spain', dial: '34' },
                ],
            },
        },
    },
    {
        name: 'mode-toggle',
        title: 'Dark-mode toggle (open)',
        component: KinetixModeToggle,
        width: 220,
        openSelector: '#specimen button',
    },
    {
        name: 'accessibility-menu',
        title: 'Accessibility quick-menu (open)',
        component: KinetixAccessibilityMenu,
        width: 340,
        openSelector: '#specimen button',
    },
    {
        name: 'announcements',
        title: 'Announcements (open)',
        component: KinetixAnnouncements,
        width: 420,
        openSelector: '#specimen button',
    },
    {
        // The whole header row in one shot: every trigger is the same `outline`
        // + `icon-sm` button, so drift (a borderless bell, a taller search box)
        // is visible at a glance instead of only in a running app.
        name: 'header-controls',
        title: 'Header controls (one row)',
        component: HeaderControls,
        width: 620,
        frame: 'card',
    },
    {
        name: 'header-controls-narrow',
        title: 'Header controls (narrow / mobile)',
        component: HeaderControls,
        // Media queries read the VIEWPORT, not the frame — a full-page capture
        // is the only way to see the sub-`sm` rendering.
        width: 320,
        fullPage: true,
    },
    {
        name: 'announcement-manager',
        title: 'Announcement manager',
        component: KinetixAnnouncementManager,
        width: 720,
        frame: 'card',
    },
    {
        name: 'alert-colors',
        title: 'Alerts — status colors (soft)',
        component: AlertColors,
        width: 640,
    },
    {
        name: 'alert-solid',
        title: 'Alerts — solid fills',
        component: AlertSolid,
        width: 640,
    },
    {
        name: 'alert-variants',
        title: 'Alerts — outline, accent, dismissible with actions',
        component: AlertVariants,
        width: 640,
    },
    {
        name: 'announcement-banner',
        title: 'Announcement banner (carousel)',
        component: KinetixAnnouncementBanner,
        props: { autoplay: 0 },
        width: 640,
    },
    {
        name: 'announcement-banner-colorized',
        title: 'Announcement banner (level-colored, soft)',
        component: KinetixAnnouncementBanner,
        props: { autoplay: 0, variant: 'soft' },
        width: 640,
    },
    {
        name: 'announcement-banner-fixed',
        title: 'Announcement banner (fixed top)',
        component: KinetixAnnouncementBanner,
        props: { autoplay: 0, position: 'fixed-top' },
        width: 900,
        fullPage: true,
    },
    {
        name: 'cookie-consent',
        title: 'Cookie consent bar',
        component: KinetixCookieConsent,
        width: 700,
        fullPage: true,
    },
    {
        name: 'reports-center-launcher',
        title: 'Reports Center — launcher',
        component: KinetixReportLauncher,
        width: 700,
    },
    {
        name: 'reports-center-runs',
        title: 'Reports Center — runs table',
        component: KinetixReportRunsTable,
        width: 760,
    },
    {
        name: 'reports-center-schedules',
        title: 'Reports Center — scheduled reports',
        component: KinetixReportSchedules,
        width: 760,
    },
    {
        name: 'reports-center',
        title: 'Reports Center — tabbed (launcher, runs, schedules)',
        component: KinetixReportsCenter,
        width: 760,
    },
    {
        name: 'confidential-mask',
        title: 'Confidential Fields — masked vs. unlocked',
        component: ConfidentialMaskShowcase,
        frame: 'card',
        width: 380,
    },
    {
        name: 'confidential-unlock',
        title: 'Confidential Fields — unlock dialog (open)',
        component: KinetixConfidentialUnlock,
        width: 340,
        openSelector: '#specimen button',
    },
    {
        name: 'language-switcher',
        title: 'Language switcher (open)',
        component: KinetixLanguageSwitcher,
        width: 240,
        openSelector: '#specimen button',
    },
    {
        name: 'team-switcher',
        title: 'Team switcher (open)',
        component: KinetixTeamSwitcher,
        width: 280,
        openSelector: '#specimen button',
    },
    {
        name: 'team-switcher-search',
        title: 'Team switcher, truncated list with search (open)',
        component: defineComponent({
            name: 'GalleryTruncatedTeamSwitcher',
            setup() {
                // The shared list is capped: the menu opens on a search box.
                Object.assign(
                    (usePage().props as Record<string, any>).kinetix_teams,
                    {
                        truncated: true,
                        total: 48,
                        searchUrl: '/_kinetix/team-switcher/teams',
                    },
                );

                return () => h(KinetixTeamSwitcher);
            },
        }),
        width: 300,
        openSelector: '#specimen button',
    },
    {
        name: 'team-switcher-sidebar',
        title: 'Team switcher, sidebar variant',
        component: KinetixTeamSwitcher,
        width: 260,
        props: { variant: 'sidebar' },
    },
    {
        name: 'online-users',
        title: 'Online users (presence)',
        component: KinetixOnlineUsers,
        frame: 'card',
        width: 300,
    },
    {
        name: 'queue-stats',
        title: 'Queue health (Horizon widget)',
        component: KinetixQueueStats,
        width: 560,
    },
    {
        name: 'health-status',
        title: 'System health (spatie/laravel-health)',
        component: KinetixHealthStatus,
        width: 420,
    },
    {
        name: 'copyable-input',
        title: 'Copyable / revealable inputs',
        component: CopyableInputShowcase,
        frame: 'card',
        width: 380,
    },
    {
        name: 'period-filter',
        title: 'Period filter (segmented + select)',
        component: PeriodFilterShowcase,
        frame: 'card',
        width: 420,
    },
    {
        name: 'timezone-picker',
        title: 'Timezone picker (grouped, offset-only)',
        component: TimezonePickerShowcase,
        frame: 'card',
        width: 420,
    },
    {
        name: 'timezone-picker-open',
        title: 'Timezone picker — searchable dropdown open',
        component: KinetixTimezonePicker,
        frame: 'card',
        width: 340,
        openSelector: '#specimen button',
        props: {
            modelValue: 'America/Mexico_City',
            regions: ['America'],
        },
    },
    {
        name: 'media-library',
        title: 'Media library (grid, reorder, upload)',
        component: KinetixMediaLibrary,
        frame: 'card',
        width: 560,
        props: {
            uploadToken: 'demo',
            value: [
                {
                    id: 1,
                    name: 'hero.jpg',
                    size: 248000,
                    mime: 'image/svg+xml',
                    url: "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Crect width='160' height='160' fill='%232bb89a'/%3E%3C/svg%3E",
                },
                {
                    id: 2,
                    name: 'banner.png',
                    size: 512000,
                    mime: 'image/svg+xml',
                    url: "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Crect width='160' height='160' fill='%236366f1'/%3E%3C/svg%3E",
                },
                {
                    id: 3,
                    name: 'specs.pdf',
                    size: 96000,
                    mime: 'application/pdf',
                    url: '#',
                },
            ],
        },
    },
    {
        name: 'table-repeater',
        title: 'Table repeater (editable rows)',
        component: KinetixTableRepeater,
        frame: 'card',
        width: 840,
        props: {
            errors: {},
            comp: {
                name: 'items',
                addActionLabel: 'Add product',
                exportable: true,
                summarize: { qty: 'sum', price: 'sum' },
                schema: [
                    { name: 'name', label: 'Product', type: 'text-input' },
                    { name: 'qty', label: 'Qty', type: 'number-field' },
                    { name: 'price', label: 'Price', type: 'number-field' },
                ],
            },
            modelValue: [
                { id: 1, name: 'Keyboard', qty: 2, price: 49 },
                { id: 2, name: 'Mouse', qty: 5, price: 25 },
                { id: 3, name: 'Monitor', qty: 1, price: 320 },
            ],
        },
    },
    {
        name: 'comments',
        title: 'Comments (threaded)',
        component: KinetixComments,
        frame: 'card',
        width: 600,
        props: { commentableType: 'App\\Models\\Post', commentableId: 1 },
    },
    {
        name: 'mail-templates',
        title: 'Mail templates manager',
        component: KinetixMailTemplates,
        width: 920,
    },
    {
        name: 'tags',
        title: 'Tags (polymorphic)',
        component: KinetixTags,
        frame: 'card',
        width: 480,
        props: { taggableType: 'App\\Models\\Post', taggableId: 1 },
    },
    {
        name: 'notification-preferences',
        title: 'Notification preferences',
        component: KinetixNotificationPreferences,
        frame: 'card',
        width: 640,
    },
    {
        name: 'notification-preferences-mandatory',
        title: 'Notification preferences — mandatory channels locked on',
        component: NotificationPreferencesMandatorySpecimen,
        frame: 'card',
        width: 640,
    },
    {
        name: 'notification-routing',
        title: 'Notification routing — audiences and channels per type',
        component: KinetixNotificationRouting,
        width: 880,
    },
    {
        name: 'notification-routing-add',
        title: 'Notification routing — adding an audience',
        component: KinetixNotificationRouting,
        width: 880,
        height: 720,
        openSelector: '[data-test="routing-add"]',
    },
    {
        name: 'notification-routing-preview',
        title: 'Notification routing — preview of who would be notified',
        component: KinetixNotificationRouting,
        width: 880,
        height: 900,
        openSelector: '[data-test="routing-preview"]',
    },
    {
        name: 'notification-groups',
        title: 'Notification groups — named sets of members',
        component: KinetixNotificationGroups,
        width: 760,
    },
    {
        name: 'notification-groups-edit',
        title: 'Notification groups — editing a group',
        component: KinetixNotificationGroups,
        width: 760,
        height: 760,
        openSelector: '[data-test="group-edit"]',
    },
    {
        name: 'webhook-manager',
        title: 'Webhook manager',
        component: KinetixWebhookManager,
        width: 760,
    },
    {
        name: 'channel-manager',
        title: 'Channels — WhatsApp and Telegram lines',
        component: KinetixChannelManager,
        width: 880,
    },
    {
        name: 'inbox',
        title: 'Inbox — conversations on WhatsApp and Telegram lines',
        component: KinetixInbox,
        width: 1180,
        props: { conversation: 1, style: 'height: 640px' },
    },
    {
        name: 'inbox-quick-replies',
        title: 'Inbox — quick replies in the composer',
        component: KinetixInbox,
        width: 1180,
        openSelector: '[data-test="inbox-quick-replies"]',
        height: 720,
        props: { conversation: 1, style: 'height: 640px' },
    },
    {
        name: 'flow-list',
        title: "Flows — the team's bots",
        component: KinetixFlowList,
        width: 880,
    },
    {
        name: 'flow-editor',
        title: 'Flows — the visual bot editor',
        component: KinetixFlowEditor,
        width: 1280,
        props: { flowId: 1, backable: true, style: 'height: 720px' },
    },
    {
        name: 'channel-linker',
        title: 'Channels — linking a WhatsApp number by QR',
        component: KinetixChannelLinker,
        fullPage: true,
        height: 600,
        props: {
            open: true,
            channel: {
                id: 3,
                provider: 'whatsapp',
                name: 'Billing',
                status: 'connecting',
                handle: null,
                lastError: null,
                connectedAt: null,
                lastEventAt: null,
                createdAt: '2026-10-17T09:00:00Z',
            },
            initialLink: {
                status: 'connecting',
                qr: GALLERY_QR,
                pairingCode: null,
                expiresIn: 30,
            },
        },
    },
    {
        name: 'channel-linker-pairing',
        title: 'Channels — the number for a pairing code, with its country',
        component: KinetixChannelLinker,
        fullPage: true,
        height: 600,
        openSelector: '[data-test="channel-link-mode"]',
        props: {
            open: true,
            channel: {
                id: 3,
                provider: 'whatsapp',
                name: 'Billing',
                status: 'connecting',
                handle: null,
                lastError: null,
                connectedAt: null,
                lastEventAt: null,
                createdAt: '2026-10-17T09:00:00Z',
            },
            initialLink: {
                status: 'connecting',
                qr: GALLERY_QR,
                pairingCode: null,
                expiresIn: 30,
            },
            phoneField: {
                defaultCountry: 'MX',
                countries: [
                    { code: 'AR', name: 'Argentina', dial: '54' },
                    { code: 'CO', name: 'Colombia', dial: '57' },
                    { code: 'MX', name: 'Mexico', dial: '52' },
                    { code: 'ES', name: 'Spain', dial: '34' },
                    { code: 'US', name: 'United States', dial: '1' },
                ],
            },
        },
    },
    {
        name: 'gdpr-panel',
        title: 'GDPR self-service panel',
        component: KinetixGdprPanel,
        width: 640,
        props: { requirePassword: true },
    },
    {
        name: 'accessibility-panel',
        title: 'Accessibility panel',
        component: KinetixAccessibilityPanel,
        frame: 'card',
        width: 560,
    },

    // --- Form controls ---------------------------------------------------------
    {
        name: 'select',
        title: 'Select',
        component: KinetixSelect,
        frame: 'card',
        width: 420,
        props: {
            value: 'editor',
            options: { admin: 'Admin', editor: 'Editor', viewer: 'Viewer' },
        },
    },
    {
        name: 'radio-group',
        title: 'Radio group',
        component: KinetixRadioGroup,
        frame: 'card',
        width: 420,
        props: {
            value: 'yearly',
            options: { monthly: 'Monthly', yearly: 'Yearly' },
            inline: true,
        },
    },
    {
        name: 'tags-input',
        title: 'Tags input',
        component: KinetixTagsInput,
        frame: 'card',
        width: 480,
        props: { value: ['vue', 'laravel', 'inertia'] },
    },
    {
        name: 'key-value',
        title: 'Key-value',
        component: KinetixKeyValue,
        frame: 'card',
        width: 520,
        props: { value: { Plan: 'Pro', Seats: '10' } },
    },
    {
        name: 'calendar',
        title: 'Calendar',
        component: KinetixCalendar,
        frame: 'card',
        width: 460,
        props: { value: '2026-06-15', numberOfMonths: 1 },
    },

    // --- Feature UIs -----------------------------------------------------------
    {
        name: 'page-header',
        title: 'Page header',
        component: KinetixPageHeader,
        frame: 'card',
        width: 720,
        props: {
            heading: 'Orders',
            description: "Manage your store's orders.",
            actions: pageActions,
        },
    },
    {
        name: 'spotlight-trigger',
        title: 'Spotlight trigger',
        component: KinetixSpotlightTrigger,
        frame: 'card',
        width: 360,
    },
    {
        name: 'impersonation-banner',
        title: 'Impersonation banner',
        component: KinetixImpersonationBanner,
        width: 720,
    },
    {
        name: 'action-dropdown',
        title: 'Action dropdown',
        component: KinetixActionDropdown,
        frame: 'card',
        width: 360,
        props: { group: actionGroup },
    },
    {
        name: 'permission-matrix',
        title: 'Permission matrix',
        component: KinetixPermissionMatrix,
        frame: 'card',
        width: 680,
        props: {
            features: permissionFeatures,
            modelValue: ['users.view', 'orders.view'],
        },
    },
    {
        name: 'pdf-template',
        title: 'PDF template configurator',
        component: KinetixPdfTemplate,
        frame: 'card',
        width: 1000,
        props: { template: 'quote', previewHeight: 560 },
    },
    {
        name: 'integration-logs',
        title: 'Integration logs (webhook deliveries)',
        component: KinetixIntegrationLogs,
        frame: 'card',
        width: 780,
    },
    {
        name: 'integration-logs-split',
        title: 'Integration logs (list and detail side by side)',
        component: KinetixIntegrationLogs,
        props: { layout: 'split', only: 'api', logParam: false },
        frame: 'card',
        width: 1120,
        height: 720,
        openSelector: 'li:nth-child(2) > button',
    },
    {
        name: 'developers',
        title: 'Developers screen (overview)',
        component: KinetixDevelopers,
        props: { sectionParam: false, logParam: false },
        frame: 'card',
        width: 1040,
    },
    {
        name: 'role-matrix',
        title: 'Role matrix (cards + member counts)',
        component: KinetixRoleMatrix,
        frame: 'card',
        width: 760,
    },
    {
        name: 'role-matrix-editor',
        title: 'Role matrix editor (module × ability)',
        component: KinetixRoleMatrix,
        frame: 'card',
        width: 960,
        // Tall enough for the bounded layout: pinned bulk bar and footer
        // around a scrolling matrix (shorter viewports scroll the panel).
        height: 760,
        openSelector: '[aria-label^="Edit"]',
    },
    {
        name: 'member-provisioner',
        title: 'Member provisioning form',
        component: KinetixMemberProvisioner,
        frame: 'card',
        width: 640,
        props: { assignableRoles: ['editor', 'viewer', 'support-agent'] },
    },
    {
        name: 'member-activation',
        title: 'Member activation',
        component: KinetixMemberActivation,
        frame: 'card',
        width: 520,
        props: { email: 'grace@example.com', action: '#' },
    },
    {
        name: 'no-team',
        title: 'No team',
        component: KinetixNoTeam,
        frame: 'card',
        width: 520,
        props: {
            account: 'grace@example.com',
            invitations: [
                { id: 1, team: 'Acme Logistics', role: 'editor', url: '#' },
                { id: 2, team: 'Northwind Retail', role: 'viewer', url: '#' },
            ],
            createUrl: '#',
            logoutUrl: '#',
        },
    },
    {
        name: 'no-team-empty',
        title: 'No team (nothing pending)',
        component: KinetixNoTeam,
        frame: 'card',
        width: 520,
        props: { account: 'grace@example.com', logoutUrl: '#' },
    },
    {
        name: 'activity-log',
        title: 'Activity log',
        component: KinetixActivityLog,
        frame: 'card',
        width: 640,
    },
    {
        name: 'role-manager',
        title: 'Role manager',
        component: KinetixRoleManager,
        frame: 'card',
        width: 720,
    },
    {
        name: 'member-list',
        title: 'Member list',
        component: KinetixMemberList,
        frame: 'card',
        width: 760,
    },
    {
        name: 'member-list-fields',
        title: 'Member list with custom fields',
        component: MemberListWithFieldsSpecimen,
        frame: 'card',
        width: 760,
        openSelector: '[data-test="member-edit"]',
    },

    // --- Billing ---------------------------------------------------------------
    {
        name: 'subscription-status',
        title: 'Subscription status',
        component: KinetixSubscriptionStatus,
        frame: 'card',
        width: 560,
        props: {
            subscription: {
                active: true,
                onGracePeriod: false,
                status: 'active',
                endsAt: null,
                stripePrice: 'price_pro',
            },
        },
    },
    {
        name: 'invoices-table',
        title: 'Invoices table',
        component: KinetixInvoicesTable,
        frame: 'card',
        width: 640,
        props: { invoices },
    },
    {
        name: 'usage-meters',
        title: 'Metered usage — progress meters',
        component: KinetixUsageMeters,
        frame: 'card',
        width: 480,
        props: {
            metrics: [
                {
                    key: 'api_calls',
                    label: 'API calls',
                    used: 3200,
                    limit: 5000,
                    percent: 64,
                    display: '3,200 / 5,000 calls',
                    unit: 'calls',
                    color: 'primary',
                    overLimit: false,
                },
                {
                    key: 'seats',
                    label: 'Seats',
                    used: 9,
                    limit: 10,
                    percent: 90,
                    display: '9 / 10 seats',
                    unit: 'seats',
                    color: 'warning',
                    overLimit: false,
                },
                {
                    key: 'storage',
                    label: 'Storage',
                    used: 120,
                    limit: 100,
                    percent: 100,
                    display: '120 / 100 GB',
                    unit: 'GB',
                    color: 'danger',
                    overLimit: true,
                },
            ],
        },
    },
    {
        name: 'plan-lock-card',
        title: 'Plan lock — locked module card',
        component: KinetixPlanLock,
        frame: 'card',
        width: 560,
        props: {
            feature: 'capabilities.discord',
            featureName: 'Discord alerts',
            badgeLabel: 'Pro',
        },
        slots: { default: planLockContent },
    },
    {
        name: 'plan-lock-overlay',
        title: 'Plan lock — overlay over the locked panel',
        component: KinetixPlanLock,
        frame: 'card',
        width: 560,
        props: {
            feature: 'capabilities.discord',
            featureName: 'Discord alerts',
            variant: 'overlay',
        },
        slots: { default: planLockContent },
    },
    {
        name: 'plan-lock-overlay-wide',
        title: 'Plan lock — overlay over content with a long line',
        component: KinetixPlanLock,
        frame: 'card',
        width: 560,
        props: {
            feature: 'capabilities.discord',
            featureName: 'MCP server',
            variant: 'overlay',
        },
        slots: { default: planLockWideContent },
    },
    {
        name: 'plan-lock-banner',
        title: 'Plan lock — upsell banner',
        component: KinetixPlanLock,
        width: 560,
        props: {
            featureName: 'Real-time alerts',
            variant: 'banner',
            badgeLabel: 'Pro',
        },
    },
    {
        name: 'plan-lock-badge',
        title: 'Plan lock — padlocked navigation item',
        component: KinetixPlanLock,
        frame: 'card',
        width: 320,
        props: {
            feature: 'capabilities.discord',
            variant: 'badge',
        },
        slots: { default: planLockNavItem },
    },

    // --- Widgets ---------------------------------------------------------------
    {
        name: 'chart-widget',
        title: 'Chart widget',
        component: KinetixChartWidget,
        width: 700,
        props: { widget: chartWidget },
    },
    {
        name: 'chart-area',
        title: 'Chart — stacked area + legend',
        component: KinetixChartWidget,
        width: 700,
        props: { widget: areaChartWidget },
    },
    {
        name: 'chart-metrics',
        title: 'Chart — header metrics + action',
        component: KinetixChartWidget,
        width: 700,
        props: {
            widget: {
                id: 'revenue-metrics',
                type: 'chart',
                columnSpan: 12,
                sort: 0,
                title: 'Total Revenue',
                description: 'Income in the last 28 days',
                headerActions: [
                    { label: 'Export', url: '#', icon: 'download' },
                ],
                data: {
                    chartType: 'bar',
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                    datasets: [
                        { label: 'Desktop', data: [42, 58, 51, 38, 33, 60] },
                        { label: 'Mobile', data: [40, 45, 30, 52, 38, 35] },
                    ],
                    metrics: [
                        { label: 'Desktop', value: '24,828', badge: null },
                        { label: 'Mobile', value: '25,010', badge: null },
                    ],
                },
            },
        },
    },
    {
        name: 'hero-widget',
        title: 'Hero / CTA widget',
        component: KinetixHeroWidget,
        width: 520,
        props: {
            widget: {
                id: 'hero',
                type: 'hero',
                columnSpan: 4,
                sort: 0,
                title: 'Congratulations Toby! 🎉',
                data: {
                    subtitle: 'Best seller of the month',
                    value: '$15,231.89',
                    delta: '+65% from last month',
                    deltaColor: 'success',
                    actionLabel: 'View Sales',
                    actionUrl: '#',
                    gradient: true,
                },
            },
        },
    },
    {
        name: 'progress-widget',
        title: 'Progress widget — goal bar',
        component: KinetixProgressWidget,
        width: 360,
        props: {
            widget: {
                id: 'goal',
                type: 'progress',
                columnSpan: 4,
                sort: 0,
                title: 'Monthly goal',
                description: 'Revenue toward target',
                data: {
                    value: 7200,
                    target: 10000,
                    percent: 72,
                    display: '$7,200',
                    caption: 'of $10,000',
                    color: 'success',
                    ring: false,
                },
            },
        },
    },
    {
        name: 'progress-widget-ring',
        title: 'Progress widget — goal ring',
        component: KinetixProgressWidget,
        width: 280,
        props: {
            widget: {
                id: 'quota',
                type: 'progress',
                columnSpan: 3,
                sort: 0,
                title: 'Storage used',
                data: {
                    value: 64,
                    target: 100,
                    percent: 64,
                    display: '64%',
                    caption: '64 GB of 100 GB',
                    color: 'info',
                    ring: true,
                },
            },
        },
    },
    {
        name: 'chart-hbar',
        title: 'Chart — horizontal bars',
        component: KinetixChartWidget,
        width: 480,
        props: { widget: hBarChartWidget },
    },
    {
        name: 'chart-donut',
        title: 'Chart — donut with center label',
        component: KinetixChartWidget,
        width: 480,
        props: { widget: donutChartWidget },
    },
    {
        name: 'table-widget',
        title: 'Table widget',
        component: KinetixTableWidget,
        width: 560,
        props: { widget: tableWidget },
    },
    {
        name: 'custom-widget',
        title: 'Custom widget',
        component: KinetixCustomWidget,
        width: 520,
        props: { widget: customWidget },
        slots: {
            default: () =>
                h(
                    'p',
                    { class: 'text-sm text-muted-foreground' },
                    'Anything can go inside a custom widget.',
                ),
        },
    },
    {
        name: 'widgets-grid-masonry',
        title: 'Widgets grid — masonry layout',
        component: KinetixWidgetsGrid,
        width: 1040,
        props: {
            grid: {
                columns: 12,
                gap: '1.5rem',
                layout: 'masonry',
                dense: false,
                masonryColumns: { default: 1, sm: 2, lg: 3 },
                widgets: [
                    statsWidget,
                    listWidget,
                    chartWidget,
                    hBarChartWidget,
                    donutChartWidget,
                    tableWidget,
                ],
            },
        },
    },
    {
        name: 'table-reorderable',
        title: 'Table — reorderable + selectable',
        component: KinetixTable,
        width: 760,
        props: {
            table: {
                heading: 'Sections',
                description: null,
                poll: null,
                isStriped: false,
                model: 'token',
                columns: [
                    col('header', { label: 'Header' }),
                    col('type', { label: 'Section type' }),
                    col('status', { label: 'Status', isBadge: true }),
                ],
                filters: [],
                recordActions: [actionGroup],
                toolbarActions: [],
                bulkActions: [
                    {
                        label: 'Delete',
                        icon: 'trash',
                        color: 'danger',
                        type: 'button',
                        openUrlInNewTab: false,
                    },
                ],
                footerActions: [],
                records: [
                    {
                        header: 'Technical approach',
                        type: 'Narrative',
                        status: 'Done',
                        _c: 'success',
                    },
                    {
                        header: 'Table of contents',
                        type: 'Table of contents',
                        status: 'Done',
                        _c: 'success',
                    },
                    {
                        header: 'Design',
                        type: 'Narrative',
                        status: 'In Process',
                        _c: 'warning',
                    },
                ].map((r, i) => ({
                    id: i + 1,
                    values: {
                        header: r.header,
                        type: r.type,
                        status: r.status,
                    },
                    icons: {},
                    iconColors: {},
                    badgeColors: { status: r._c },
                    descriptions: {},
                    recordUrl: null,
                    actions: [actionGroup],
                })),
                isPaginated: false,
                paginationPageOptions: [10],
                pagination: null,
                state: {
                    search: '',
                    sort: '',
                    direction: 'asc',
                    filters: {},
                    perPage: 10,
                },
                queryPrefix: '',
                summaries: {},
                hasSummaries: false,
                reorderable: true,
                savedViewsKey: 'App\\Models\\Product',
            },
        },
    },
    {
        name: 'event-calendar',
        title: 'Event calendar',
        component: KinetixEventCalendar,
        frame: 'card',
        width: 860,
        props: {
            locale: 'en-US',
            anchorDate: '2026-06-10',
            calendar: {
                heading: null,
                timezone: 'UTC',
                events: [
                    {
                        id: 1,
                        title: 'Product launch',
                        start: '2026-06-04T00:00:00+00:00',
                        end: null,
                        allDay: true,
                        color: '#22c55e',
                        url: null,
                        description: null,
                    },
                    {
                        id: 2,
                        title: 'Design sprint',
                        start: '2026-06-10T00:00:00+00:00',
                        end: '2026-06-13T00:00:00+00:00',
                        allDay: true,
                        color: '#3b82f6',
                        url: null,
                        description: null,
                    },
                    {
                        id: 3,
                        title: '1:1 with Ada',
                        start: '2026-06-18T00:00:00+00:00',
                        end: null,
                        allDay: true,
                        color: '#a855f7',
                        url: null,
                        description: null,
                    },
                    {
                        id: 4,
                        title: 'Release v2',
                        start: '2026-06-18T00:00:00+00:00',
                        end: null,
                        allDay: true,
                        color: '#f59e0b',
                        url: null,
                        description: null,
                    },
                    {
                        id: 5,
                        title: 'Retro',
                        start: '2026-06-26T00:00:00+00:00',
                        end: null,
                        allDay: true,
                        color: null,
                        url: null,
                        description: null,
                    },
                ],
            },
        },
    },
    {
        name: 'event-calendar-week',
        title: 'Event calendar — week view',
        component: KinetixEventCalendar,
        frame: 'card',
        width: 860,
        props: {
            locale: 'en-US',
            views: ['month', 'week', 'day'],
            view: 'week',
            anchorDate: '2026-06-10',
            startHour: 8,
            endHour: 17,
            calendar: {
                heading: null,
                timezone: 'UTC',
                model: 'demo',
                // Events drag to another slot, and their end edge drags to
                // a new end.
                moveable: true,
                resizable: true,
                events: [
                    {
                        id: 1,
                        title: 'Team standup',
                        start: '2026-06-10T09:00:00+00:00',
                        end: '2026-06-10T09:30:00+00:00',
                        allDay: false,
                        color: '#22c55e',
                        url: null,
                        description: null,
                    },
                    {
                        id: 2,
                        title: 'Design sprint',
                        start: '2026-06-08T00:00:00+00:00',
                        end: '2026-06-12T00:00:00+00:00',
                        allDay: true,
                        color: '#3b82f6',
                        url: null,
                        description: null,
                    },
                    {
                        id: 3,
                        title: 'Client call',
                        start: '2026-06-10T15:00:00+00:00',
                        end: '2026-06-10T16:00:00+00:00',
                        allDay: false,
                        color: '#f59e0b',
                        url: '/events/3',
                        description: 'Quarterly review with Acme Inc.',
                    },
                ],
            },
        },
    },
    {
        name: 'event-calendar-day',
        title: 'Event calendar — day view',
        component: KinetixEventCalendar,
        frame: 'card',
        width: 620,
        props: {
            locale: 'en-US',
            views: ['month', 'week', 'day'],
            view: 'day',
            anchorDate: '2026-06-10',
            startHour: 8,
            endHour: 17,
            calendar: {
                heading: null,
                timezone: 'UTC',
                events: [
                    {
                        id: 1,
                        title: 'Team standup',
                        start: '2026-06-10T09:00:00+00:00',
                        end: '2026-06-10T09:30:00+00:00',
                        allDay: false,
                        color: '#22c55e',
                        url: null,
                        description: null,
                    },
                    {
                        id: 2,
                        title: 'Client call',
                        start: '2026-06-10T15:00:00+00:00',
                        end: '2026-06-10T16:00:00+00:00',
                        allDay: false,
                        color: '#f59e0b',
                        url: '/events/2',
                        description: 'Quarterly review with Acme Inc.',
                    },
                ],
            },
        },
    },
    {
        name: 'event-calendar-details',
        title: 'Event calendar — event details popup',
        component: KinetixEventCalendar,
        frame: 'card',
        width: 860,
        openSelector: '#specimen button:has-text("Client call")',
        props: {
            locale: 'en-US',
            anchorDate: '2026-06-10',
            calendar: {
                heading: null,
                timezone: 'UTC',
                events: [
                    {
                        id: 1,
                        title: 'Client call',
                        start: '2026-06-10T15:00:00+00:00',
                        end: '2026-06-10T16:00:00+00:00',
                        allDay: false,
                        color: '#f59e0b',
                        url: '/events/1',
                        description: 'Quarterly review with Acme Inc.',
                        actions: [
                            {
                                name: 'edit',
                                label: 'Edit',
                                icon: 'pencil',
                                color: 'primary',
                                viewType: 'button',
                                isIconButton: false,
                                shouldOpenInNewTab: false,
                                shouldClose: false,
                                shouldMarkAsRead: false,
                                shouldMarkAsUnread: false,
                                requiresConfirmation: false,
                                url: '/events/1/edit',
                                inertiaVisit: { method: 'get' },
                            },
                            {
                                name: 'delete',
                                label: 'Delete',
                                icon: 'trash',
                                color: 'danger',
                                viewType: 'button',
                                isIconButton: false,
                                shouldOpenInNewTab: false,
                                shouldClose: false,
                                shouldMarkAsRead: false,
                                shouldMarkAsUnread: false,
                                requiresConfirmation: true,
                                modalHeading: 'Delete this event?',
                                url: '/events/1',
                                inertiaVisit: { method: 'delete' },
                            },
                        ],
                    },
                ],
            },
        },
    },
    {
        name: 'kanban',
        title: 'Kanban board',
        component: KinetixKanban,
        frame: 'card',
        width: 920,
        props: {
            kanban: {
                heading: null,
                model: 'demo',
                // Cards drop at the slot under the pointer and reorder within
                // their column.
                reorderable: true,
                columns: [
                    {
                        key: 'todo',
                        label: 'To Do',
                        color: '#64748b',
                        cards: [
                            {
                                id: 1,
                                title: 'Draft the proposal',
                                description: 'Due Friday',
                            },
                            {
                                id: 2,
                                title: 'Collect requirements',
                                description: null,
                            },
                        ],
                    },
                    {
                        key: 'doing',
                        label: 'In Progress',
                        color: '#3b82f6',
                        cards: [
                            {
                                id: 3,
                                title: 'Design the dashboard',
                                description: 'Ada',
                            },
                        ],
                    },
                    {
                        key: 'done',
                        label: 'Done',
                        color: '#22c55e',
                        cards: [
                            {
                                id: 4,
                                title: 'Kickoff meeting',
                                description: null,
                            },
                        ],
                    },
                ],
            },
        },
    },
    {
        name: 'table-summaries',
        title: 'Table with summaries',
        component: KinetixTable,
        width: 720,
        props: {
            table: {
                heading: 'Orders',
                description: null,
                poll: null,
                isStriped: false,
                model: 'token',
                columns: [
                    col('reference'),
                    col('status'),
                    col('total', { alignment: 'right', hasSummary: true }),
                ],
                filters: [],
                recordActions: [],
                toolbarActions: [],
                bulkActions: [],
                footerActions: [],
                records: [
                    { reference: 'INV-1001', status: 'Paid', total: '$150.00' },
                    { reference: 'INV-1002', status: 'Paid', total: '$250.00' },
                    {
                        reference: 'INV-1003',
                        status: 'Pending',
                        total: '$90.00',
                    },
                ].map((values, i) => ({
                    id: i + 1,
                    values,
                    icons: {},
                    iconColors: {},
                    badgeColors: {},
                    descriptions: {},
                    recordUrl: null,
                    actions: [],
                })),
                isPaginated: false,
                paginationPageOptions: [10],
                pagination: null,
                state: {
                    search: '',
                    sort: '',
                    direction: 'asc',
                    filters: {},
                    perPage: 10,
                },
                queryPrefix: '',
                summaries: { total: [{ label: 'Total', value: '$490.00' }] },
                hasSummaries: true,
            },
        },
    },

    ...columnSpecimens.map((spec) => ({
        name: spec.name,
        title: spec.title,
        component: KinetixTable,
        width: 720,
        props: { table: spec.table },
    })),
    {
        name: 'modal-scroll',
        title: 'Modal shell — long forms stay reachable',
        component: ModalScrollPage,
        width: 900,
        // Captured OPEN: the panel is bounded, the header and footer pinned,
        // the body scrolling — the claim the docs make about long forms.
        openSelector: '[data-testid="open-pinned"]',
    },
    {
        name: 'toaster-initial-flash',
        title: 'Toaster — a toast the page arrived with',
        component: ToasterFlashPage,
        width: 720,
        height: 240,
    },
    {
        name: 'table-icon-actions',
        title: 'Table — icon-only row actions sharing one tooltip',
        component: KinetixTable,
        width: 760,
        props: {
            table: (() => {
                const actions = [
                    { name: 'view', label: 'View', icon: 'eye' },
                    { name: 'edit', label: 'Edit', icon: 'pencil' },
                    {
                        name: 'delete',
                        label: 'Delete',
                        icon: 'trash',
                        color: 'danger',
                    },
                ].map((action) =>
                    rmAction({ type: 'action', isIconButton: true, ...action }),
                );
                const table = rmTable(
                    'invoices_',
                    ['code', 'customer'],
                    [
                        { code: 'A-0007', customer: 'Acme Inc.' },
                        { code: 'A-0008', customer: 'Globex' },
                        { code: 'A-0009', customer: 'Initech' },
                    ],
                    { heading: 'Invoices', recordActions: actions },
                );

                return {
                    ...table,
                    records: table.records.map((record) => ({
                        ...record,
                        actions,
                    })),
                };
            })(),
        },
    },
    {
        // Simple resource whose View/Edit modals show the record reference
        // (the /tables/record/resolve fixture returns one).
        name: 'table-record-reference',
        title: 'Table — record modals with a discreet record reference',
        component: KinetixTable,
        width: 960,
        height: 520,
        openSelector: '#specimen [data-action="view"]',
        props: {
            table: rmTable(
                'orders_',
                ['code', 'customer'],
                [
                    { code: 'A-0007', customer: 'Acme Inc.' },
                    { code: 'A-0008', customer: 'Globex' },
                ],
                {
                    heading: 'Orders',
                    recordActions: [
                        rmAction({
                            type: 'action',
                            name: 'view',
                            label: 'View',
                            modal: 'view',
                        }),
                        rmAction({
                            type: 'action',
                            name: 'edit',
                            label: 'Edit',
                            modal: 'edit',
                        }),
                    ],
                    records: [
                        { code: 'A-0007', customer: 'Acme Inc.' },
                        { code: 'A-0008', customer: 'Globex' },
                    ].map((values, i) => ({
                        id: i + 1,
                        values,
                        icons: {},
                        iconColors: {},
                        badgeColors: {},
                        descriptions: {},
                        recordUrl: null,
                        actions: [
                            rmAction({
                                type: 'action',
                                name: 'view',
                                label: 'View',
                                modal: 'view',
                            }),
                            rmAction({
                                type: 'action',
                                name: 'edit',
                                label: 'Edit',
                                modal: 'edit',
                            }),
                        ],
                    })),
                    recordModals: {
                        enabled: true,
                        token: 'demo-orders-descriptor',
                        source: 'server',
                        hasForm: true,
                        hasInfolist: true,
                        createForm: {
                            schema: [
                                {
                                    type: 'text-input',
                                    name: 'customer',
                                    label: 'Customer',
                                },
                            ],
                            data: { customer: '' },
                            rules: {},
                            operation: 'create',
                        },
                    },
                },
            ),
        },
    },
    {
        name: 'relation-managers',
        title: 'Relation managers — tabs, modal CRUD, pickers',
        component: KinetixRelationManagers,
        width: 1100,
        props: { managers: relationManagers },
    },
    {
        name: 'table-grouped',
        title: 'Table — grouped by category (collapsible)',
        component: KinetixTable,
        width: 960,
        props: {
            table: catalogTable({
                groups: [
                    {
                        column: 'category',
                        label: 'Category',
                        collapsible: true,
                    },
                ],
                defaultGroup: 'category',
            }),
        },
    },
    {
        name: 'table-deferred-stats',
        title: 'Table — deferred stats (fetched after the rows)',
        component: KinetixTable,
        width: 960,
        props: {
            table: catalogTable({
                deferStats: true,
                aggregatesDescriptor: 'signed',
            }),
        },
    },
    {
        name: 'table-form-filter',
        title: 'Table — form filters (open)',
        component: KinetixTable,
        width: 960,
        openSelector: '#specimen button:has-text("Filters")',
        props: {
            table: catalogTable({
                filters: [
                    {
                        name: 'created',
                        label: 'Created between',
                        default: null,
                        type: 'form',
                        schema: [
                            datePicker('from', 'From'),
                            datePicker('until', 'Until'),
                        ],
                    },
                    {
                        name: 'owner',
                        label: 'Owner',
                        default: null,
                        type: 'form',
                        schema: [
                            ti('first', 'First name', 'full'),
                            ti('last', 'Last name', 'full'),
                            ti('email', 'Email', 'full'),
                        ],
                    },
                ],
            }),
        },
    },
    {
        name: 'table-filters',
        title: 'Table — every filter type (open)',
        component: KinetixTable,
        width: 960,
        height: 1090,
        openSelector: '#specimen button:has-text("Filters")',
        props: {
            table: catalogTable({
                filters: [
                    {
                        name: 'status',
                        label: 'Status',
                        default: null,
                        type: 'select',
                        options: { active: 'Active', draft: 'Draft' },
                    },
                    {
                        name: 'customer',
                        label: 'Customer',
                        default: null,
                        type: 'select',
                        isSearchable: true,
                        options: { acme: 'Acme', globex: 'Globex' },
                    },
                    {
                        name: 'issued_at',
                        label: 'Issued',
                        default: null,
                        type: 'date-range',
                        useCalendar: false,
                    },
                    {
                        name: 'total',
                        label: 'Total',
                        default: null,
                        type: 'number-range',
                    },
                    {
                        name: 'due_at',
                        label: 'Due on',
                        default: null,
                        type: 'date',
                        useCalendar: true,
                    },
                    {
                        name: 'paid_at',
                        label: 'Paid at',
                        default: null,
                        type: 'datetime',
                        useCalendar: true,
                    },
                    {
                        name: 'month',
                        label: 'Month',
                        default: null,
                        type: 'month',
                        useCalendar: true,
                    },
                    {
                        name: 'year',
                        label: 'Year',
                        default: null,
                        type: 'year',
                        useCalendar: true,
                    },
                    {
                        name: 'week',
                        label: 'Week',
                        default: null,
                        type: 'week',
                        useCalendar: true,
                    },
                    {
                        name: 'address',
                        label: 'Address',
                        default: null,
                        type: 'address',
                    },
                    {
                        name: 'channels',
                        label: 'Channels',
                        default: null,
                        type: 'multi-select',
                        options: { web: 'Web', store: 'Store' },
                    },
                    {
                        name: 'overdue',
                        label: 'Overdue',
                        default: null,
                        type: 'checkbox',
                    },
                ],
            }),
        },
    },
    {
        name: 'table-form-action',
        title: 'Table — form action (modal open)',
        component: KinetixTable,
        width: 960,
        openSelector: '#specimen button:has-text("Invite member")',
        props: {
            table: catalogTable({
                formActionDescriptor: 'signed',
                toolbarActions: [
                    {
                        name: 'invite',
                        label: 'Invite member',
                        icon: 'plus',
                        color: null,
                        type: 'button',
                        openUrlInNewTab: false,
                        isFormAction: true,
                        modalHeading: 'Invite a member',
                        modalDescription:
                            'They get an email with a sign-in link.',
                        form: {
                            schema: [
                                ti('name', 'Full name', 'full'),
                                ti('email', 'Email address', 'full'),
                                datePicker('starts', 'Starts on'),
                            ],
                            data: {},
                            rules: {},
                            operation: 'create',
                        },
                    },
                ],
            }),
        },
    },
    {
        name: 'infolist-tabs',
        title: 'Infolist — nested tabs kept in the query string',
        component: KinetixInfolist,
        width: 720,
        props: { infolist: tabbedInfolist },
    },
    {
        name: 'form-wizard',
        title: 'Form wizard — current step kept in the query string',
        component: KinetixFormSchema,
        frame: 'card',
        width: 720,
        props: { schema: formWizardSchema, values: {}, errors: {} },
    },
    {
        name: 'tour-reveal',
        title: 'Tours — steps inside closed tabs and a wizard step',
        component: TourRevealPage,
        frame: 'card',
        width: 900,
        height: 760,
    },
    {
        name: 'tour-trigger',
        title: 'Tours — page actions with data-action, replay trigger',
        component: TourPage,
        frame: 'card',
        width: 900,
        height: 640,
    },
    {
        name: 'importer-many-fields',
        title: 'Importer — thirty fields, a ten-column file (modal surface)',
        component: ImporterLauncher,
        width: 900,
        height: 800,
        openSelector: '#specimen button',
    },
    {
        name: 'form-wizard-filled',
        title: 'Form wizard — earlier steps complete (an edit form)',
        component: KinetixFormSchema,
        frame: 'card',
        width: 720,
        props: {
            schema: formWizardSchema,
            values: { email: 'ada@example.com', company: 'Analytical Engines' },
            errors: {},
        },
    },
    {
        name: 'infolist-repeatable',
        title: 'Infolist — key-value + repeatable entries',
        component: KinetixInfolist,
        width: 720,
        props: { infolist: repeatableInfolist },
    },
    {
        name: 'generator',
        title: 'Generator — standalone with the preset picker',
        component: KinetixGenerator,
        frame: 'card',
        width: 600,
        props: {
            presets: true,
            config: {
                preset: 'password-strong',
                length: 24,
                copyable: true,
                revealable: true,
            },
        },
    },
    {
        name: 'generator-fields',
        title: 'Generator — fields in a form',
        component: KinetixFormSchema,
        width: 700,
        props: {
            values: { first: 'José', last: 'Núñez' },
            errors: {},
            schema: [
                ti('first', 'First', 'full'),
                ti('last', 'Last', 'full'),
                generatorField('username', 'Username', {
                    kind: 'username',
                    pattern: '{first}.{last}',
                }),
                generatorField('api_key', 'API key', {
                    preset: 'api-key',
                    copyable: true,
                }),
                generatorField('passphrase', 'Passphrase', {
                    preset: 'passphrase',
                    masked: true,
                    copyable: true,
                }),
            ],
        },
    },
];
