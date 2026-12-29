/**
 * Stub of @/composables/useKinetixHttp for the gallery. `kinetixFetch` returns
 * canned fixtures based on the URL so self-fetching components (e.g. the
 * onboarding checklist) render fully without a backend.
 */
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

/** An importer with many fields against a narrow file: stays a modal. */
const importHeaders = [
    'Número',
    'Nombre',
    'Correo',
    'Teléfono',
    'Puesto',
    'Departamento',
    'Salario',
    'SDI',
    'Usuario',
    'PIN',
];
const importFields = [
    'number',
    'name',
    'email',
    'phone',
    'position',
    'department',
    'salary',
    'sdi',
    'username',
    'pin',
    'password',
    'rfc',
    'curp',
    'nss',
    'birth_date',
    'hire_date',
    'shift',
    'plant',
    'manager',
    'cost_center',
    'bank',
    'clabe',
    'street',
    'city',
    'state',
    'zip',
    'emergency_contact',
    'emergency_phone',
    'blood_type',
    'notes',
];

/** Set by the members-with-fields specimen: the index then reports custom member fields. */
const membersWithFields = (): boolean =>
    (globalThis as { __kinetixMemberFields?: boolean })
        .__kinetixMemberFields === true;

/** Set by the locked-mandatory preferences specimen: a type then carries mandatory channels. */
const prefsWithMandatory = (): boolean =>
    (globalThis as { __kinetixPrefsMandatory?: boolean })
        .__kinetixPrefsMandatory === true;

const galleryMemberFieldValues = {
    portal_access: true,
    badge: 'EMP-0042',
    branch_ids: ['1', '3'],
    shift: 'night',
};

/**
 * The custom fields of the members specimen. The toggle is edit-only: the
 * audit measures the page behind an open dialog too, and a switch under the
 * overlay reads as an uncovered small target.
 */
const galleryMemberFieldsForm = (withToggle = true) => ({
    schema: [
        {
            type: 'text-input',
            name: 'badge',
            label: 'Badge number',
            columnSpan: 1,
        },
        ...(withToggle
            ? [
                  {
                      type: 'toggle',
                      name: 'portal_access',
                      label: 'Independent portal access',
                      columnSpan: 1,
                  },
              ]
            : []),
        {
            type: 'checkbox-list',
            name: 'branch_ids',
            label: 'Branches',
            columnSpan: 1,
            isBulkToggleable: true,
            options: { '1': 'Downtown', '2': 'Airport', '3': 'Harbor' },
        },
        {
            type: 'select',
            name: 'shift',
            label: 'Shift',
            columnSpan: 1,
            options: { day: 'Day', night: 'Night' },
        },
    ],
    data: { portal_access: false, badge: '', branch_ids: [], shift: 'day' },
    rules: {},
    operation: 'create',
    precognitive: false,
    validationUrl: null,
    validationMethod: 'post',
    recomputeDescriptor: null,
});

const galleryChannelLogs = [
    ['messages.upsert', 'processed', 200, 24, 1, 'Sales'],
    [null, 'rejected', 401, 2, 0, 'Support bot'],
    ['connection.update', 'processed', 200, 12, 0, 'Sales'],
    ['presence.update', 'ignored', 200, 3, 0, 'Sales'],
].map(([event, outcome, statusCode, durationMs, messages, name], index) => ({
    id: 21 + index,
    event,
    outcome,
    statusCode,
    durationMs,
    messages,
    error: null,
    payload: null,
    channelName: name,
    provider: name === 'Sales' ? 'whatsapp' : 'telegram',
    createdAt: `2026-07-10T10:0${4 - index}:12Z`,
}));

const galleryWebhookLogs = [
    {
        id: 1,
        durationMs: 86,
        event: 'order.created',
        statusCode: 200,
        success: true,
        attempt: 1,
        createdAt: '2026-07-10T10:04:00Z',
        payload: { order_id: 981, total: '129.90' },
        response: '{"ok":true}',
        endpointName: 'Billing hook',
        endpointUrl: 'https://api.acme.dev/hooks/billing',
    },
    {
        id: 2,
        deliveryId: 'd-2',
        durationMs: 214,
        event: 'invoice.paid',
        statusCode: 500,
        success: false,
        attempt: 3,
        createdAt: '2026-07-10T09:58:00Z',
        payload: { invoice_id: 'inv_204' },
        response: 'Server error',
        endpointName: 'ERP sync',
        endpointUrl: 'https://erp.acme.dev/webhooks',
    },
    {
        id: 3,
        durationMs: 91,
        event: 'order.shipped',
        statusCode: 200,
        success: true,
        attempt: 1,
        createdAt: '2026-07-10T09:41:00Z',
        payload: { order_id: 975 },
        response: '{"ok":true}',
        endpointName: 'Billing hook',
        endpointUrl: 'https://api.acme.dev/hooks/billing',
    },
    {
        id: 4,
        durationMs: 10002,
        event: 'customer.updated',
        statusCode: 500,
        success: false,
        attempt: 3,
        createdAt: '2026-07-10T09:57:00Z',
        payload: { customer_id: 88 },
        response: 'Server error',
        endpointName: 'ERP sync',
        endpointUrl: 'https://erp.acme.dev/webhooks',
    },
];

const galleryApiLogs = [
    {
        id: 11,
        method: 'GET',
        path: '/api/v1/orders',
        status: 200,
        durationMs: 24,
        tokenName: 'Zapier',
        tokenId: 3,
        ip: '34.12.0.8',
        requestBody: null,
        responseBody: null,
        createdAt: '2026-07-10T10:05:00Z',
        userAgent: 'Zapier',
    },
    {
        id: 12,
        requestId: '5f0c1c1e-8f0b-4a57-9d3a-2f6f0b7c9e11',
        query: { notify: 'true' },
        requestHeaders: {
            accept: 'application/json',
            'content-type': 'application/json',
        },
        method: 'POST',
        path: '/api/v1/orders',
        status: 422,
        durationMs: 41,
        tokenName: 'CI bot',
        tokenId: 5,
        ip: '10.0.0.9',
        requestBody: { sku: 'A-1', qty: 2 },
        responseBody: '{"message":"The sku is invalid."}',
        createdAt: '2026-07-10T10:02:00Z',
        userAgent: 'Acme-CLI/2.1.0',
    },
    {
        id: 13,
        method: 'DELETE',
        path: '/api/v1/orders/975',
        status: 204,
        durationMs: 18,
        tokenName: 'Zapier',
        tokenId: 3,
        ip: '34.12.0.8',
        requestBody: null,
        responseBody: null,
        createdAt: '2026-07-10T09:47:00Z',
        userAgent: 'Zapier',
    },
    {
        id: 14,
        method: 'GET',
        path: '/api/v1/invoices/310',
        status: 404,
        durationMs: 12,
        tokenName: 'Zapier',
        tokenId: 3,
        ip: '34.12.0.8',
        requestBody: null,
        responseBody: '{"message":"Not found."}',
        createdAt: '2026-07-10T08:31:00Z',
        userAgent: 'Zapier',
    },
];

const fixtures: Array<{ match: RegExp; data: unknown }> = [
    // AddressPicker locations mode: Mexico's states, then Jalisco's cities.
    {
        match: /\/forms\/locations\?.*level=states.*country=MX/,
        data: {
            complete: true,
            options: [
                { value: '1', label: 'Aguascalientes' },
                { value: '9', label: 'Ciudad de México' },
                { value: '14', label: 'Jalisco' },
                { value: '19', label: 'Nuevo León' },
            ],
        },
    },
    {
        match: /\/forms\/locations\?.*level=cities.*state=14/,
        data: {
            complete: true,
            options: [
                { value: '1401', label: 'Guadalajara' },
                { value: '1402', label: 'Tlaquepaque' },
                { value: '1403', label: 'Zapopan' },
            ],
        },
    },
    {
        match: /\/forms\/locations\?.*level=neighborhoods.*city=1401/,
        data: {
            complete: true,
            options: [
                { value: '44160-1', label: 'Americana', postalCode: '44160' },
                {
                    value: '44160-2',
                    label: 'Arcos Vallarta',
                    postalCode: '44160',
                },
                { value: '44150-1', label: 'Lafayette', postalCode: '44150' },
            ],
        },
    },
    {
        match: /\/forms\/locations\?.*level=postal-code.*code=44160/,
        data: {
            match: {
                state: { value: '14', label: 'Jalisco' },
                city: { value: '1401', label: 'Guadalajara' },
                neighborhoods: [
                    {
                        value: '44160-1',
                        label: 'Americana',
                        postalCode: '44160',
                    },
                    {
                        value: '44160-2',
                        label: 'Arcos Vallarta',
                        postalCode: '44160',
                    },
                ],
            },
        },
    },
    {
        match: /\/forms\/locations\?.*level=postal-code/,
        data: { match: null },
    },
    { match: /\/forms\/locations\?/, data: { complete: true, options: [] } },
    {
        match: /\/imports\/(upload|preview)/,
        data: {
            headers: importHeaders,
            rows: [importHeaders.map((_, i) => `value ${i + 1}`)],
            columns: importFields.map((name, i) => ({
                name,
                label: name
                    .replace(/_/g, ' ')
                    .replace(/^./, (c) => c.toUpperCase()),
                isRequired: i < 2,
                guesses: [],
            })),
            options: {
                delimiter: ',',
                enclosure: '"',
                skipLines: 0,
                hasHeader: true,
            },
            settings: {
                hasPreview: true,
                previewRows: 10,
                previewColumns: 8,
                layout: 'auto',
                fullscreenThreshold: 12,
                maxUploadSize: 102400,
                template: 'employees.csv',
            },
            autoMapping: Object.fromEntries(
                importFields.map((name, i) => [
                    name,
                    i < importHeaders.length ? i : null,
                ]),
            ),
            isExactMatch: false,
            fileToken: 'gallery-file',
            totalRows: 120,
        },
    },
    {
        // Deferred table stats: the specimen's KPI cards arrive after the rows.
        match: /\/tables\/aggregates/,
        data: {
            stats: [
                {
                    label: 'Products',
                    value: '1,284',
                    icon: 'package',
                    color: 'info',
                    description: 'In the catalog',
                },
                {
                    label: 'Active',
                    value: '1,102',
                    description: '+4% vs last month',
                    descriptionIcon: 'trending-up',
                    descriptionColor: 'success',
                    chart: [1010, 1032, 1048, 1061, 1080, 1102],
                },
                {
                    label: 'Archived',
                    value: '182',
                    icon: 'archive',
                    color: 'warning',
                    description: 'Hidden from the store',
                },
            ],
            summaries: {},
            hasSummaries: false,
        },
    },
    {
        // Help article specimen: a Spanish reader on an English-only article,
        // so the fallback notice + language chips both render.
        match: /\/help\/article\//,
        data: {
            slug: '02-products',
            title: 'Products',
            group: 'Catalog',
            html: '<h1>Products</h1><p>Every product in your catalog lives here — create them one by one or import a spreadsheet.</p><h2>Creating a product</h2><p>Open <strong>Catalog → Products</strong> and press <em>New product</em>. Name and price are required; everything else can wait.</p><h2>Importing in bulk</h2><p>Download the template, fill it in, and drop it on the importer. Rows that fail validation come back as a CSV you can fix and re-upload.</p>',
            locale: 'en',
            requestedLocale: 'es',
            isFallback: true,
            availableLocales: ['en', 'pt'],
            prev: { slug: '01-dashboard', title: 'Dashboard' },
            next: { slug: '03-billing', title: 'Billing' },
        },
    },
    {
        match: /\/help(\?|$)/,
        data: {
            locale: 'es',
            locales: ['en', 'es', 'pt'],
            articles: [
                {
                    slug: '01-panel',
                    title: 'El panel',
                    group: 'Primeros pasos',
                    icon: 'layout-dashboard',
                    excerpt: 'Tus widgets de un vistazo, y cómo reordenarlos.',
                    locale: 'es',
                    isFallback: false,
                },
                {
                    slug: '02-productos',
                    title: 'Productos',
                    group: 'Primeros pasos',
                    icon: 'package',
                    excerpt: 'Crea, importa y organiza tu catálogo.',
                    locale: 'es',
                    isFallback: false,
                },
                {
                    slug: '03-billing',
                    title: 'Billing and invoices',
                    group: 'Cuenta',
                    icon: 'credit-card',
                    excerpt: 'Plans, payment methods and invoice downloads.',
                    locale: 'en',
                    isFallback: true,
                },
            ],
        },
    },
    {
        match: /\/mail-templates\/preview$/,
        data: {
            subject: 'Welcome to Acme, Ada!',
            html: '<h1>Hi Ada 👋</h1><p>Thanks for joining Acme. Your trial ends on <strong>July 15</strong>.</p><p><a href="#">Get started →</a></p>',
        },
    },
    {
        match: /\/mail-templates$/,
        data: {
            test: { recipients: 'self', email: 'ada@example.com' },
            templates: [
                {
                    id: 1,
                    key: 'welcome',
                    name: 'Welcome email',
                    subject: 'Welcome to Acme, {{ name }}!',
                    body: '# Hi {{ name }} 👋\n\nThanks for joining Acme. Your trial ends on **{{ trial_ends }}**.\n\n[Get started →](#)',
                    format: 'markdown',
                    variables: [
                        { key: 'name', label: 'Name', sample: 'Ada' },
                        {
                            key: 'trial_ends',
                            label: 'Trial end',
                            sample: 'July 15',
                        },
                    ],
                    enabled: true,
                },
                {
                    id: 2,
                    key: 'receipt',
                    name: 'Order receipt',
                    subject: 'Your receipt #{{ order }}',
                    body: 'Thanks for your order **#{{ order }}** — total {{ total }}.',
                    format: 'markdown',
                    variables: [],
                    enabled: true,
                },
                {
                    id: 3,
                    key: 'password-reset',
                    name: 'Password reset',
                    subject: 'Reset your password',
                    body: '<p>Click to reset.</p>',
                    format: 'html',
                    variables: [],
                    enabled: false,
                },
            ],
        },
    },
    {
        match: /\/health$/,
        data: {
            available: true,
            status: 'warning',
            checkedAt: '2026-06-27T10:00:00Z',
            checks: [
                {
                    name: 'database',
                    label: 'Database',
                    status: 'ok',
                    message: 'Reachable',
                },
                {
                    name: 'cache',
                    label: 'Cache',
                    status: 'ok',
                    message: 'Working',
                },
                { name: 'redis', label: 'Redis', status: 'ok', message: null },
                {
                    name: 'disk',
                    label: 'Used Disk Space',
                    status: 'warning',
                    message: 'Disk usage at 85%',
                },
                {
                    name: 'queue',
                    label: 'Queue',
                    status: 'ok',
                    message: 'Default queue healthy',
                },
            ],
        },
    },
    {
        match: /\/queue$/,
        data: {
            horizon: true,
            status: 'running',
            throughput: 128,
            recentJobs: 4200,
            failedJobs: 2,
            failed: [
                {
                    id: 'a1b2',
                    connection: 'redis',
                    queue: 'emails',
                    name: 'SendInvoiceEmail',
                    failedAt: '2026-06-27T09:14:00Z',
                },
                {
                    id: 'c3d4',
                    connection: 'redis',
                    queue: 'exports',
                    name: 'GenerateReport',
                    failedAt: '2026-06-27T08:02:00Z',
                },
            ],
            queues: [
                { name: 'default', connection: null, size: 12, wait: 3 },
                { name: 'emails', connection: null, size: 4, wait: 1 },
                { name: 'exports', connection: null, size: 0, wait: 0 },
            ],
        },
    },
    {
        match: /\/tokens$/,
        data: {
            tokens: [
                {
                    id: 1,
                    name: 'CI deploy',
                    abilities: ['posts.read', 'posts.write'],
                    lastUsedAt: '2026-06-20T10:00:00Z',
                    createdAt: '2026-06-01T09:00:00Z',
                    expiresAt: '2026-12-31T23:59:59Z',
                },
                {
                    id: 2,
                    name: 'Zapier',
                    abilities: ['*'],
                    lastUsedAt: null,
                    createdAt: '2026-06-18T14:30:00Z',
                    expiresAt: null,
                },
                {
                    id: 3,
                    name: 'Legacy import',
                    abilities: ['posts.read'],
                    lastUsedAt: '2026-01-05T08:00:00Z',
                    createdAt: '2025-11-01T08:00:00Z',
                    expiresAt: '2026-02-01T00:00:00Z',
                },
            ],
            scopes: {
                'posts.read': 'Read posts',
                'posts.write': 'Write posts',
            },
        },
    },
    {
        match: /\/flows$/,
        data: {
            flows: [
                {
                    id: 1,
                    name: 'Welcome & menu',
                    status: 'active',
                    trigger: { type: 'first_message' },
                    channelIds: null,
                    priority: 10,
                    version: 3,
                    unpublished: true,
                    runs: 1284,
                    activeRuns: 12,
                    updatedAt: '2026-10-17T10:00:00Z',
                },
                {
                    id: 2,
                    name: 'Order status',
                    status: 'active',
                    trigger: {
                        type: 'keyword',
                        keywords: ['order', 'pedido', 'tracking'],
                        match: 'contains',
                    },
                    channelIds: [1],
                    priority: 5,
                    version: 1,
                    unpublished: false,
                    runs: 342,
                    activeRuns: 3,
                    updatedAt: '2026-10-15T10:00:00Z',
                },
                {
                    id: 3,
                    name: 'Satisfaction survey',
                    status: 'draft',
                    trigger: { type: 'manual' },
                    channelIds: null,
                    priority: 0,
                    version: null,
                    unpublished: true,
                    runs: 0,
                    activeRuns: 0,
                    updatedAt: '2026-10-17T09:00:00Z',
                },
            ],
            lines: [
                { id: 1, name: 'Sales', provider: 'whatsapp' },
                { id: 2, name: 'Support bot', provider: 'telegram' },
            ],
        },
    },
    {
        match: /\/flows\/\d+\/stats/,
        data: {
            version: { id: 3, number: 3 },
            runs: 1284,
            nodes: {
                start: { entered: 1284, waiting: 0, stopped: 0, completed: 0 },
                hours: { entered: 1284, waiting: 0, stopped: 0, completed: 0 },
                menu: { entered: 1102, waiting: 9, stopped: 41, completed: 0 },
                closed: {
                    entered: 182,
                    waiting: 0,
                    stopped: 0,
                    completed: 182,
                },
                prices: {
                    entered: 512,
                    waiting: 0,
                    stopped: 0,
                    completed: 512,
                },
                order: { entered: 377, waiting: 3, stopped: 12, completed: 0 },
                api: { entered: 362, waiting: 0, stopped: 0, completed: 362 },
                human: { entered: 172, waiting: 0, stopped: 172, completed: 0 },
            },
        },
    },
    {
        match: /\/flows\/\d+\/simulate/,
        data: {
            entries: [
                {
                    kind: 'bot',
                    text: 'Hi Test contact! What can we help you with?',
                    options: ['Prices', 'Track my order', 'Talk to someone'],
                },
            ],
            state: {
                node: 'menu',
                variables: { contact: { name: 'Test contact' } },
                attempts: 0,
                status: 'waiting_reply',
            },
            node: 'menu',
            status: 'waiting_reply',
            path: ['start', 'hours', 'menu'],
        },
    },
    {
        match: /\/flows\/\d+$/,
        data: {
            flow: {
                id: 1,
                name: 'Welcome & menu',
                status: 'active',
                trigger: { type: 'first_message' },
                channelIds: null,
                priority: 10,
                version: 3,
                unpublished: true,
                runs: 1284,
                activeRuns: 12,
                updatedAt: '2026-10-17T10:00:00Z',
                graph: {
                    nodes: [
                        {
                            id: 'start',
                            type: 'start',
                            position: { x: 0, y: 140 },
                            data: {},
                        },
                        {
                            id: 'hours',
                            type: 'hours',
                            position: { x: 300, y: 120 },
                            data: {
                                timezone: 'America/Mexico_City',
                                schedule: null,
                            },
                        },
                        {
                            id: 'menu',
                            type: 'options',
                            position: { x: 620, y: 0 },
                            data: {
                                text: 'Hi {{contact.name}}! What can we help you with?',
                                variable: 'topic',
                                options: [
                                    { id: 'o1', label: 'Prices' },
                                    { id: 'o2', label: 'Track my order' },
                                    { id: 'o3', label: 'Talk to someone' },
                                ],
                            },
                        },
                        {
                            id: 'closed',
                            type: 'message',
                            position: { x: 620, y: 330 },
                            data: {
                                text: "We're closed now. We open at 9:00 and will reply first thing.",
                            },
                        },
                        {
                            id: 'prices',
                            type: 'message',
                            position: { x: 960, y: -120 },
                            data: {
                                text: 'Here is our price list: https://acme.mx/prices',
                            },
                        },
                        {
                            id: 'order',
                            type: 'question',
                            position: { x: 960, y: 60 },
                            data: {
                                text: "What's your order number?",
                                variable: 'order_id',
                                validate: 'number',
                            },
                        },
                        {
                            id: 'api',
                            type: 'http',
                            position: { x: 1280, y: 40 },
                            data: {
                                method: 'GET',
                                url: 'https://api.acme.mx/orders/{{order_id}}',
                                save: [{ variable: 'state', path: 'status' }],
                            },
                        },
                        {
                            id: 'human',
                            type: 'handoff',
                            position: { x: 960, y: 260 },
                            data: {
                                assign_to: null,
                                note: 'Wants to talk to someone about {{topic}}',
                            },
                        },
                    ],
                    edges: [
                        {
                            id: 'e1',
                            source: 'start',
                            sourceHandle: 'next',
                            target: 'hours',
                        },
                        {
                            id: 'e2',
                            source: 'hours',
                            sourceHandle: 'open',
                            target: 'menu',
                        },
                        {
                            id: 'e3',
                            source: 'hours',
                            sourceHandle: 'closed',
                            target: 'closed',
                        },
                        {
                            id: 'e4',
                            source: 'menu',
                            sourceHandle: 'o1',
                            target: 'prices',
                        },
                        {
                            id: 'e5',
                            source: 'menu',
                            sourceHandle: 'o2',
                            target: 'order',
                        },
                        {
                            id: 'e6',
                            source: 'menu',
                            sourceHandle: 'o3',
                            target: 'human',
                        },
                        {
                            id: 'e7',
                            source: 'order',
                            sourceHandle: 'next',
                            target: 'api',
                        },
                    ],
                },
                problems: [],
                versions: [
                    { id: 3, number: 3, createdAt: '2026-10-16T10:00:00Z' },
                    { id: 2, number: 2, createdAt: '2026-10-10T10:00:00Z' },
                ],
                nodeTypes: [
                    'start',
                    'message',
                    'question',
                    'options',
                    'condition',
                    'set',
                    'http',
                    'delay',
                    'hours',
                    'handoff',
                    'end',
                ],
                lines: [
                    { id: 1, name: 'Sales', provider: 'whatsapp' },
                    { id: 2, name: 'Support bot', provider: 'telegram' },
                ],
                members: [
                    { id: 2, name: 'Grace Hopper' },
                    { id: 3, name: 'Alan Turing' },
                ],
            },
        },
    },
    {
        match: /\/inbox\/replies$/,
        data: {
            replies: [
                {
                    id: 1,
                    shortcut: 'horario',
                    body: 'Abrimos de lunes a sábado de 9:00 a 19:00.',
                },
                {
                    id: 2,
                    shortcut: 'precios',
                    body: 'Hola {{contact.name}}, te comparto nuestra lista de precios: https://acme.mx/precios',
                },
                {
                    id: 3,
                    shortcut: 'envio',
                    body: 'Enviamos a todo el país en 2 a 3 días hábiles.',
                },
            ],
            canManage: true,
        },
    },
    {
        match: /\/inbox\?/,
        data: {
            conversations: [
                {
                    id: 1,
                    channel: { id: 1, provider: 'whatsapp', name: 'Sales' },
                    contactKey: '5215599999999',
                    contactName: 'Ada Lovelace',
                    isGroup: false,
                    assignee: { id: 2, name: 'Grace Hopper' },
                    lastMessage: {
                        id: 16,
                        conversationId: 1,
                        direction: 'in',
                        type: 'text',
                        body: 'Perfect, I will pay by transfer today.',
                        status: 'received',
                        error: null,
                        hasMedia: false,
                        mediaReady: false,
                        mediaMime: null,
                        mediaName: null,
                        mediaSize: null,
                        replyTo: null,
                        authorName: null,
                        sentAt: '2026-10-17T10:42:00Z',
                    },
                    lastMessageAt: '2026-10-17T10:42:00Z',
                    unread: 2,
                    archived: false,
                },
                {
                    id: 2,
                    channel: {
                        id: 2,
                        provider: 'telegram',
                        name: 'Support bot',
                    },
                    contactKey: '4242',
                    contactName: 'Linus Torvalds',
                    isGroup: false,
                    assignee: null,
                    lastMessage: {
                        id: 9,
                        conversationId: 2,
                        direction: 'out',
                        type: 'text',
                        body: 'We just restarted your service, try again.',
                        status: 'sent',
                        error: null,
                        hasMedia: false,
                        mediaReady: false,
                        mediaMime: null,
                        mediaName: null,
                        mediaSize: null,
                        replyTo: null,
                        authorName: 'Grace Hopper',
                        sentAt: '2026-10-17T09:15:00Z',
                    },
                    lastMessageAt: '2026-10-17T09:15:00Z',
                    unread: 0,
                    archived: false,
                },
                {
                    id: 3,
                    channel: { id: 1, provider: 'whatsapp', name: 'Sales' },
                    contactKey: '5215511111111',
                    contactName: 'Margaret Hamilton',
                    isGroup: false,
                    assignee: null,
                    lastMessage: {
                        id: 7,
                        conversationId: 3,
                        direction: 'in',
                        type: 'document',
                        body: null,
                        status: 'received',
                        error: null,
                        hasMedia: true,
                        mediaReady: true,
                        mediaMime: 'application/pdf',
                        mediaName: 'purchase-order.pdf',
                        mediaSize: 182000,
                        replyTo: null,
                        authorName: null,
                        sentAt: '2026-10-16T18:03:00Z',
                    },
                    lastMessageAt: '2026-10-16T18:03:00Z',
                    unread: 1,
                    archived: false,
                },
                {
                    id: 4,
                    channel: { id: 1, provider: 'whatsapp', name: 'Sales' },
                    contactKey: '5215522222222',
                    contactName: null,
                    isGroup: false,
                    assignee: { id: 3, name: 'Alan Turing' },
                    lastMessage: {
                        id: 5,
                        conversationId: 4,
                        direction: 'note',
                        type: 'text',
                        body: 'Waiting for the invoice data.',
                        status: 'sent',
                        error: null,
                        hasMedia: false,
                        mediaReady: false,
                        mediaMime: null,
                        mediaName: null,
                        mediaSize: null,
                        replyTo: null,
                        authorName: 'Alan Turing',
                        sentAt: '2026-10-13T12:00:00Z',
                    },
                    lastMessageAt: '2026-10-13T12:00:00Z',
                    unread: 0,
                    archived: false,
                },
            ],
            hasMore: false,
            channels: [
                {
                    id: 1,
                    provider: 'whatsapp',
                    name: 'Sales',
                    status: 'connected',
                    broadcast: null,
                },
                {
                    id: 2,
                    provider: 'telegram',
                    name: 'Support bot',
                    status: 'connected',
                    broadcast: null,
                },
            ],
            me: { id: 2, seesAll: true },
            poll: { list: 0, thread: 0 },
            composer: {
                maxUploadKb: 16384,
                accept: 'image/jpeg,image/png,application/pdf',
            },
        },
    },
    {
        match: /\/inbox\/\d+\/messages/,
        data: {
            hasMore: false,
            messages: [
                {
                    id: 10,
                    conversationId: 1,
                    direction: 'in',
                    type: 'text',
                    body: 'Hi! Do you ship to Guadalajara?',
                    status: 'received',
                    error: null,
                    hasMedia: false,
                    mediaReady: false,
                    mediaMime: null,
                    mediaName: null,
                    mediaSize: null,
                    replyTo: null,
                    authorName: null,
                    sentAt: '2026-10-16T17:20:00Z',
                },
                {
                    id: 11,
                    conversationId: 1,
                    direction: 'out',
                    type: 'text',
                    body: 'We do! Delivery takes 2–3 business days.',
                    status: 'read',
                    error: null,
                    hasMedia: false,
                    mediaReady: false,
                    mediaMime: null,
                    mediaName: null,
                    mediaSize: null,
                    replyTo: {
                        id: 10,
                        body: 'Hi! Do you ship to Guadalajara?',
                        type: 'text',
                        direction: 'in',
                    },
                    authorName: 'Grace Hopper',
                    sentAt: '2026-10-16T17:24:00Z',
                },
                {
                    id: 12,
                    conversationId: 1,
                    direction: 'note',
                    type: 'text',
                    body: 'Returning customer — offer free shipping.',
                    status: 'sent',
                    error: null,
                    hasMedia: false,
                    mediaReady: false,
                    mediaMime: null,
                    mediaName: null,
                    mediaSize: null,
                    replyTo: null,
                    authorName: 'Grace Hopper',
                    sentAt: '2026-10-17T10:30:00Z',
                },
                {
                    id: 13,
                    conversationId: 1,
                    direction: 'out',
                    type: 'document',
                    body: 'Here is your quote.',
                    status: 'delivered',
                    error: null,
                    hasMedia: true,
                    mediaReady: true,
                    mediaMime: 'application/pdf',
                    mediaName: 'quote-2041.pdf',
                    mediaSize: 243000,
                    replyTo: null,
                    authorName: 'Grace Hopper',
                    sentAt: '2026-10-17T10:34:00Z',
                },
                {
                    id: 14,
                    conversationId: 1,
                    direction: 'out',
                    type: 'text',
                    body: 'Shipping is on us this time.',
                    status: 'failed',
                    error: "Couldn't reach the provider. Try again in a moment.",
                    hasMedia: false,
                    mediaReady: false,
                    mediaMime: null,
                    mediaName: null,
                    mediaSize: null,
                    replyTo: null,
                    authorName: 'Grace Hopper',
                    sentAt: '2026-10-17T10:35:00Z',
                },
                {
                    id: 15,
                    conversationId: 1,
                    direction: 'in',
                    type: 'text',
                    body: 'Thanks! Can I pay by transfer?',
                    status: 'received',
                    error: null,
                    hasMedia: false,
                    mediaReady: false,
                    mediaMime: null,
                    mediaName: null,
                    mediaSize: null,
                    replyTo: null,
                    authorName: null,
                    sentAt: '2026-10-17T10:41:00Z',
                },
                {
                    id: 17,
                    conversationId: 1,
                    direction: 'out',
                    type: 'text',
                    body: 'Yes, the account details are on the quote.',
                    status: 'delivered',
                    error: null,
                    hasMedia: false,
                    mediaReady: false,
                    mediaMime: null,
                    mediaName: null,
                    mediaSize: null,
                    replyTo: null,
                    authorName: null,
                    sentAt: '2026-10-17T10:41:30Z',
                    fromPhone: true,
                },
                {
                    id: 16,
                    conversationId: 1,
                    direction: 'in',
                    type: 'text',
                    body: 'Perfect, I will pay by transfer today.',
                    status: 'received',
                    error: null,
                    hasMedia: false,
                    mediaReady: false,
                    mediaMime: null,
                    mediaName: null,
                    mediaSize: null,
                    replyTo: null,
                    authorName: null,
                    sentAt: '2026-10-17T10:42:00Z',
                },
            ],
        },
    },
    {
        match: /\/inbox\/\d+\/read$/,
        data: { status: 'ok' },
    },
    {
        match: /\/channels$/,
        data: {
            channels: [
                {
                    id: 1,
                    provider: 'whatsapp',
                    name: 'Sales',
                    status: 'connected',
                    handle: '+52 55 1234 5678',
                    lastError: null,
                    connectedAt: '2026-10-12T15:00:00Z',
                    lastEventAt: '2026-10-17T08:40:00Z',
                    createdAt: '2026-10-12T14:58:00Z',
                },
                {
                    id: 2,
                    provider: 'telegram',
                    name: 'Support bot',
                    status: 'connected',
                    handle: '@acme_support_bot',
                    lastError: null,
                    connectedAt: '2026-10-14T10:00:00Z',
                    lastEventAt: '2026-10-17T08:12:00Z',
                    createdAt: '2026-10-14T10:00:00Z',
                },
                {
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
                {
                    id: 4,
                    provider: 'telegram',
                    name: 'Old promo bot',
                    status: 'failed',
                    handle: '@acme_promo_bot',
                    lastError:
                        'Telegram rejected this bot token. Copy it again from BotFather.',
                    connectedAt: null,
                    lastEventAt: null,
                    createdAt: '2026-09-01T10:00:00Z',
                },
            ],
            providers: [
                {
                    key: 'whatsapp',
                    label: 'WhatsApp',
                    methods: ['qr', 'pairing_code'],
                },
                { key: 'telegram', label: 'Telegram', methods: ['token'] },
            ],
            limit: 5,
            broadcast: null,
        },
    },
    {
        // POST: asking the provider for a QR / pairing code changes the line.
        match: /\/channels\/\d+\/link$/,
        data: {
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
            link: {
                status: 'connecting',
                qr: null,
                pairingCode: 'K7Q2-9XWD',
                expiresIn: 60,
            },
        },
    },
    {
        // The team switcher's search, when the shared list is truncated.
        match: /\/team-switcher\/teams\?/,
        data: {
            teams: [
                {
                    id: 41,
                    name: 'Globex Logistics',
                    url: '#',
                    current: false,
                    initials: 'GL',
                },
                {
                    id: 42,
                    name: 'Globex Retail',
                    url: '#',
                    current: false,
                    initials: 'GR',
                },
            ],
            truncated: false,
        },
    },
    {
        match: /\/channels\/\d+\/status$/,
        data: {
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
        },
    },
    {
        match: /\/webhooks$/,
        data: {
            endpoints: [
                {
                    id: 1,
                    name: 'Order events',
                    url: 'https://example.com/hooks/orders',
                    events: ['order.created', 'order.shipped'],
                    active: true,
                    createdAt: '2026-06-10T09:00:00Z',
                },
                {
                    id: 2,
                    name: 'Billing sync',
                    url: 'https://example.com/hooks/billing',
                    events: ['invoice.paid'],
                    active: false,
                    createdAt: '2026-06-12T11:00:00Z',
                },
            ],
            events: {
                'order.created': 'Order created',
                'order.shipped': 'Order shipped',
                'invoice.paid': 'Invoice paid',
            },
            examples: ['order.created', 'order.shipped'],
            catcher: 'https://webhookcatcher.com',
        },
    },
    {
        match: /\/activity(\?|$)/,
        data: {
            data: [
                {
                    id: 1,
                    event: 'updated',
                    description: null,
                    causerName: 'Ada Lovelace',
                    causerId: 1,
                    subjectType: 'Order',
                    subjectId: 1042,
                    changes: {
                        // A JSON value has no spaces to wrap at.
                        old: { status: 'pending', receipt: null },
                        attributes: {
                            status: 'paid',
                            receipt:
                                '{"path":"orders\\/receipts\\/7f3c9a1e2b4d5f60a8c7e9b1d3f5a7c9.pdf"}',
                        },
                    },
                    createdAt: '2026-06-20T10:00:00Z',
                },
                {
                    id: 2,
                    event: 'created',
                    description: null,
                    causerName: 'Grace Hopper',
                    causerId: 2,
                    subjectType: 'Order',
                    subjectId: 1043,
                    changes: { old: {}, attributes: {} },
                    createdAt: '2026-06-19T16:30:00Z',
                },
            ],
            pagination: { current_page: 1, last_page: 1 },
        },
    },
    {
        match: /\/pdf-templates\/quote$/,
        data: {
            key: 'quote',
            label: 'Quotation',
            hasLogo: false,
            fields: [
                {
                    name: 'accent',
                    type: 'color',
                    label: 'Accent color',
                    default: '#6366f1',
                    help: null,
                    palette: [
                        '#6366f1',
                        '#8b5cf6',
                        '#0ea5e9',
                        '#10b981',
                        '#f59e0b',
                        '#ef4444',
                        '#ec4899',
                        '#0f172a',
                    ],
                    options: {},
                    maxLength: null,
                },
                {
                    name: 'font',
                    type: 'select',
                    label: 'Typography',
                    default: 'sans',
                    help: null,
                    palette: [],
                    options: { sans: 'Sans', serif: 'Serif' },
                    maxLength: null,
                },
                {
                    name: 'doc_title',
                    type: 'text',
                    label: 'Document title',
                    default: 'Quotation',
                    help: null,
                    palette: [],
                    options: {},
                    maxLength: 60,
                },
                {
                    name: 'striped',
                    type: 'toggle',
                    label: 'Striped rows',
                    default: true,
                    help: null,
                    palette: [],
                    options: {},
                    maxLength: null,
                },
                {
                    name: 'signature',
                    type: 'toggle',
                    label: 'Signature line',
                    default: false,
                    help: null,
                    palette: [],
                    options: {},
                    maxLength: null,
                },
            ],
            settings: {
                accent: '#6366f1',
                font: 'sans',
                doc_title: 'Quotation',
                striped: true,
                signature: false,
            },
            defaults: {
                accent: '#6366f1',
                font: 'sans',
                doc_title: 'Quotation',
                striped: true,
                signature: false,
            },
        },
    },
    {
        match: /\/developers$/,
        data: {
            tokens: true,
            webhooks: true,
            apiLogs: true,
            channels: true,
            referenceUrl: '#api-reference',
        },
    },
    {
        // The three attempts of one delivery.
        match: /\/webhooks\/logs\/2\/attempts$/,
        data: [1, 2, 3].map((attempt) => ({
            ...galleryWebhookLogs[1],
            id: attempt === 3 ? 2 : 100 + attempt,
            attempt,
            durationMs: [10003, 187, 214][attempt - 1],
            statusCode: attempt === 1 ? null : 500,
            createdAt:
                ['2026-07-10T09:51:50Z', '2026-07-10T09:52:00Z'][attempt - 1] ??
                '2026-07-10T09:58:00Z',
        })),
    },
    ...(['webhooks/logs', 'api-logs', 'channels/webhook-logs'] as const).map(
        (feed, index) => {
            const points = Array.from({ length: 24 }, (_, hour) => {
                const total = Math.round(
                    [34, 160, 72][index] *
                        (1.15 + Math.sin((hour - 7) / 3.8)) *
                        (hour % 5 === 2 ? 0.7 : 1),
                );

                return {
                    at: new Date(
                        Date.UTC(2026, 6, 9, 10 + hour, 5),
                    ).toISOString(),
                    total,
                    failed:
                        index === 2
                            ? Number(hour === 15)
                            : [6, 15, 16].includes(hour)
                              ? Math.ceil(total / 7)
                              : 0,
                };
            });
            const sum = (key: 'total' | 'failed') =>
                points.reduce((all, point) => all + point[key], 0);

            return {
                match: new RegExp(`/${feed}/metrics`),
                data: {
                    range: 'day',
                    from: points[0].at,
                    to: '2026-07-10T10:05:00Z',
                    total: sum('total'),
                    failed: sum('failed'),
                    medianMs: [187, 41, 23][index],
                    p95Ms: [1840, 318, 96][index],
                    points,
                },
            };
        },
    ),
    // One log, as a deep link or the developers overview opens it.
    ...galleryChannelLogs.map((log) => ({
        match: new RegExp(`/channels/webhook-logs/${log.id}$`),
        data: log,
    })),
    {
        match: /\/channels\/webhook-logs\?.*result=failed/,
        data: {
            data: galleryChannelLogs.filter((log) => log.statusCode !== 200),
            pagination: { current_page: 1, last_page: 1, total: 1 },
        },
    },
    {
        match: /\/channels\/webhook-logs\?/,
        data: {
            data: galleryChannelLogs,
            pagination: { current_page: 1, last_page: 9, total: 131 },
        },
    },
    ...galleryWebhookLogs.map((log) => ({
        match: new RegExp(`/webhooks/logs/${log.id}$`),
        data: log,
    })),
    ...galleryApiLogs.map((log) => ({
        match: new RegExp(`/api-logs/${log.id}$`),
        data: log,
    })),
    {
        // The developers overview asks only for failures.
        match: /\/webhooks\/logs\?.*result=failed/,
        data: {
            data: galleryWebhookLogs.filter((log) => !log.success),
            pagination: { current_page: 1, last_page: 2, total: 24 },
        },
    },
    {
        match: /\/api-logs\?.*result=failed/,
        data: {
            data: galleryApiLogs.filter((log) => log.status >= 400),
            pagination: { current_page: 1, last_page: 8, total: 112 },
        },
    },
    ...[3, 5].map((token) => {
        const logs = galleryApiLogs.filter((log) => log.tokenId === token);

        return {
            match: new RegExp(`/api-logs\\?.*token=${token}`),
            data: {
                data: logs,
                pagination: {
                    current_page: 1,
                    last_page: 1,
                    total: logs.length,
                },
            },
        };
    }),
    {
        match: /\/webhooks\/logs/,
        data: {
            data: galleryWebhookLogs.slice(0, 3),
            pagination: { current_page: 1, last_page: 4, total: 58 },
        },
    },
    {
        match: /\/api-logs/,
        data: {
            data: galleryApiLogs.slice(0, 3),
            pagination: { current_page: 1, last_page: 2, total: 23 },
        },
    },
    {
        match: /\/permissions\/features$/,
        // The viewer can't grant refunds: duplicating Admin leaves it out.
        data: galleryPermissionCatalog().map((feature) => ({
            ...feature,
            abilities: feature.abilities.map((ability) => ({
                ...ability,
                grantable: ability.permission !== 'orders.refund',
            })),
        })),
    },
    {
        match: /\/permissions\/roles$/,
        data: [
            {
                id: 1,
                name: 'admin',
                usersCount: 3,
                permissions: [
                    'users.viewAny',
                    'users.view',
                    'users.create',
                    'users.update',
                    'users.delete',
                    'orders.viewAny',
                    'orders.view',
                    'orders.update',
                    'orders.refund',
                    'reports.viewAny',
                    'reports.create',
                ],
            },
            {
                id: 2,
                name: 'editor',
                usersCount: 8,
                permissions: [
                    'users.viewAny',
                    'users.view',
                    'orders.viewAny',
                    'orders.view',
                ],
            },
            {
                id: 3,
                name: 'viewer',
                usersCount: 21,
                permissions: ['users.viewAny', 'orders.viewAny'],
            },
        ],
    },
    {
        // A fresh credential to hand over (the "New link" / "New password"
        // row action) — the only response that ever carries one.
        match: /\/members\/\d+\/credential$/,
        data: {
            id: 2,
            email: 'grace@example.com',
            identifier: 'grace@example.com',
            name: null,
            role: 'viewer',
            status: 'pending',
            expired: false,
            activatedAt: null,
            expiresAt: '2026-11-01T00:00:00Z',
            invitedAt: '2026-10-25T10:00:00Z',
            credential: {
                type: 'link',
                value: 'https://acme.test/_kinetix/members/activate/2?expires=1793491200&signature=4f1c9e…',
                expiresAt: '2026-11-01T00:00:00Z',
            },
        },
    },
    {
        // One member's custom-field form (the Edit member dialog), filled
        // with their current values. The PUT that saves it has no fixture:
        // the stub answers null, which the list treats as saved.
        match: /\/members\/\d+\/fields$/,
        data: {
            form: {
                ...galleryMemberFieldsForm(),
                data: galleryMemberFieldValues,
            },
        },
    },
    {
        match: /\/members$/,
        data: {
            provisions: galleryMembers(),
            assignable_roles: ['billing', 'editor', 'support-agent', 'viewer'],
            roles: [
                {
                    name: 'billing',
                    label: null,
                    description: 'Invoices, refunds and payouts.',
                    permissions: 9,
                    global: false,
                },
                {
                    name: 'editor',
                    label: null,
                    description: null,
                    permissions: 24,
                    global: true,
                },
                {
                    name: 'support-agent',
                    label: null,
                    description: null,
                    permissions: 11,
                    global: false,
                },
                {
                    name: 'viewer',
                    label: null,
                    description: null,
                    permissions: 6,
                    global: true,
                },
            ],
            identifier_field: 'email',
            reserved_roles: ['super-admin'],
            can: {
                provision: true,
                update: true,
                revoke: true,
                credentials: true,
            },
            // The members-with-fields specimen switches these on.
            get has_fields() {
                return membersWithFields();
            },
            get fields_form() {
                return membersWithFields()
                    ? galleryMemberFieldsForm(false)
                    : null;
            },
        },
    },
    {
        match: /\/connected-accounts$/,
        data: {
            accounts: [
                {
                    id: 1,
                    provider: 'github',
                    name: 'Ada Lovelace',
                    nickname: 'ada',
                    email: 'ada@example.com',
                    avatar: null,
                    createdAt: '2026-06-01T09:00:00Z',
                },
            ],
            providers: [
                {
                    key: 'github',
                    label: 'GitHub',
                    icon: 'github',
                    color: '#181717',
                    linked: true,
                },
                {
                    key: 'google',
                    label: 'Google',
                    icon: 'google',
                    color: '#4285F4',
                    linked: false,
                },
            ],
            hasPassword: false,
        },
    },
    {
        match: /\/announcements\/manage/,
        data: {
            teamScoped: false,
            announcements: [
                {
                    id: 4,
                    title: 'Billing revamp',
                    body: 'Invoices, proration and a self-service plan switcher.',
                    level: 'feature',
                    publishedAt: null,
                    isGlobal: false,
                    status: 'draft',
                },
                {
                    id: 5,
                    title: 'Maintenance window',
                    body: 'Sunday 02:00–04:00 UTC. Exports pause; nothing is lost.',
                    level: 'info',
                    publishedAt: '2026-09-20T02:00:00Z',
                    isGlobal: true,
                    status: 'scheduled',
                },
                {
                    id: 1,
                    title: 'Dark mode is here 🌙',
                    body: 'Toggle it from the header — your choice is remembered across devices.',
                    level: 'feature',
                    publishedAt: '2026-06-26T10:00:00Z',
                    isGlobal: false,
                    status: 'published',
                },
            ],
        },
    },
    {
        match: /\/announcements\/banner/,
        data: {
            announcements: [
                {
                    id: 1,
                    title: 'Dark mode is here 🌙',
                    body: 'Toggle it from the header — your choice is **remembered across devices**.',
                    bodyHtml:
                        '<p>Toggle it from the header — your choice is <strong>remembered across devices</strong>.</p>',
                    level: 'feature',
                    color: 'success',
                    icon: 'sparkles',
                    actionLabel: 'Try it',
                    actionUrl: '/settings/appearance',
                    publishedAt: '2026-06-26T10:00:00Z',
                    isNew: true,
                },
                {
                    id: 2,
                    title: 'Faster global search',
                    body: 'Spotlight now returns results roughly 3× quicker.',
                    level: 'feature',
                    color: 'success',
                    icon: 'sparkles',
                    publishedAt: '2026-06-22T10:00:00Z',
                    isNew: true,
                },
                {
                    id: 3,
                    title: 'Fixed CSV export edge case',
                    body: 'Quoted fields with embedded newlines now round-trip correctly.',
                    level: 'fix',
                    color: 'info',
                    icon: 'wrench',
                    publishedAt: '2026-06-18T10:00:00Z',
                    isNew: false,
                },
            ],
        },
    },
    {
        match: /\/announcements$/,
        data: {
            unread: 2,
            announcements: [
                {
                    id: 1,
                    title: 'Dark mode is here 🌙',
                    body: 'Toggle it from the header — your choice is remembered across devices.',
                    level: 'feature',
                    publishedAt: '2026-06-26T10:00:00Z',
                    isNew: true,
                },
                {
                    id: 2,
                    title: 'Faster global search',
                    body: 'Spotlight now returns results roughly 3× quicker.',
                    level: 'feature',
                    publishedAt: '2026-06-22T10:00:00Z',
                    isNew: true,
                },
                {
                    id: 3,
                    title: 'Fixed CSV export edge case',
                    body: 'Quoted fields with embedded newlines now round-trip correctly.',
                    level: 'fix',
                    publishedAt: '2026-06-18T10:00:00Z',
                    isNew: false,
                },
            ],
        },
    },
    {
        match: /\/saved-views(\?|$)/,
        data: {
            views: [
                { id: 1, name: 'All products', state: {}, isDefault: false },
                { id: 2, name: 'Active', state: {}, isDefault: true },
                { id: 3, name: 'Low stock', state: {}, isDefault: false },
            ],
        },
    },
    {
        match: /\/tags(\?|$)/,
        data: { tags: ['laravel', 'vue', 'inertia', 'shadcn'] },
    },
    {
        match: /\/notification-preferences$/,
        data: {
            channels: [
                { key: 'mail', label: 'Email' },
                { key: 'database', label: 'In-app' },
                { key: 'broadcast', label: 'Push' },
            ],
            get types() {
                return [
                    {
                        key: 'orders',
                        label: 'Order updates',
                        channels: {
                            mail: true,
                            database: true,
                            broadcast: true,
                        },
                    },
                    {
                        key: 'mentions',
                        label: 'Mentions & replies',
                        channels: {
                            mail: false,
                            database: true,
                            broadcast: true,
                        },
                    },
                    {
                        key: 'marketing',
                        label: 'Marketing & tips',
                        channels: {
                            mail: false,
                            database: true,
                            broadcast: false,
                        },
                    },
                    ...(prefsWithMandatory()
                        ? [
                              {
                                  key: 'security',
                                  label: 'Security alerts',
                                  channels: {
                                      mail: true,
                                      database: true,
                                      broadcast: false,
                                  },
                                  mandatory: ['mail', 'database'],
                              },
                          ]
                        : []),
                ];
            },
        },
    },
    {
        match: /\/notification-routing\/audiences(\?|$)/,
        data: {
            members: [
                { id: 'App\\Models\\User|1', name: 'Ada Lovelace' },
                { id: 'App\\Models\\User|2', name: 'Linus Torvalds' },
                { id: 'App\\Models\\User|3', name: 'Margaret Hamilton' },
                { id: 'App\\Models\\User|4', name: 'Barbara Liskov' },
            ],
            membersComplete: true,
            roles: [
                { id: 1, name: 'Admin' },
                { id: 2, name: 'Support agent' },
            ],
            groups: [
                { id: 1, name: 'Support leads' },
                { id: 2, name: 'On call' },
            ],
        },
    },
    {
        match: /\/notification-routing\/recipients\?/,
        data: {
            recipients: [
                {
                    id: 1,
                    name: 'Ada Lovelace',
                    channels: ['mail', 'database'],
                    reason: null,
                },
                {
                    id: 2,
                    name: 'Linus Torvalds',
                    channels: ['database'],
                    reason: null,
                },
                {
                    id: 3,
                    name: 'Margaret Hamilton',
                    channels: ['mail', 'database', 'broadcast'],
                    reason: null,
                },
            ],
            skipped: [
                {
                    id: 4,
                    name: 'Barbara Liskov',
                    channels: [],
                    reason: 'opted_out',
                },
                {
                    id: 5,
                    name: 'Ken Thompson',
                    channels: [],
                    reason: 'ineligible',
                },
                {
                    id: 6,
                    name: 'Alan Kay',
                    channels: [],
                    reason: 'no_channels',
                },
            ],
            skippedCount: 3,
            hasRules: true,
            truncated: false,
        },
    },
    {
        match: /\/notification-routing\/groups$/,
        data: {
            groups: [
                {
                    id: 1,
                    name: 'Support leads',
                    description: 'Escalation contacts for the support desk',
                    members: [
                        { id: 'App\\Models\\User|1', name: 'Ada Lovelace' },
                        {
                            id: 'App\\Models\\User|3',
                            name: 'Margaret Hamilton',
                        },
                    ],
                },
                {
                    id: 2,
                    name: 'On call',
                    description: null,
                    members: [
                        { id: 'App\\Models\\User|2', name: 'Linus Torvalds' },
                        {
                            id: 'App\\Models\\User|3',
                            name: 'Margaret Hamilton',
                        },
                        { id: 'App\\Models\\User|4', name: 'Barbara Liskov' },
                    ],
                },
                { id: 3, name: 'Interns', description: null, members: [] },
            ],
        },
    },
    {
        match: /\/notification-routing\/routes/,
        data: {
            route: {
                id: 99,
                type: 'inventory.low-stock',
                audienceType: 'member',
                audienceId: '1',
                audienceLabel: 'Ada Lovelace',
                channels: ['mail'],
            },
        },
    },
    {
        match: /\/notification-routing$/,
        data: {
            channels: [
                { key: 'mail', label: 'Email' },
                { key: 'database', label: 'In-app' },
                { key: 'broadcast', label: 'Push' },
            ],
            types: [
                {
                    key: 'inventory.low-stock',
                    label: 'Low stock',
                    channels: ['mail', 'database', 'broadcast'],
                    mandatory: [],
                    requires: 'products.viewAny',
                    routes: [
                        {
                            id: 1,
                            type: 'inventory.low-stock',
                            audienceType: 'group',
                            audienceId: '1',
                            audienceLabel: 'Support leads',
                            channels: ['mail', 'database'],
                        },
                        {
                            id: 2,
                            type: 'inventory.low-stock',
                            audienceType: 'eligible',
                            audienceId: null,
                            audienceLabel: 'Everyone who can see it',
                            channels: ['database'],
                        },
                        {
                            id: 3,
                            type: 'inventory.low-stock',
                            audienceType: 'role',
                            audienceId: '1',
                            audienceLabel: 'Admin',
                            channels: ['mail', 'database', 'broadcast'],
                        },
                    ],
                },
                {
                    key: 'security.new-login',
                    label: 'New sign-in',
                    channels: ['mail', 'database'],
                    mandatory: ['mail'],
                    requires: null,
                    routes: [
                        {
                            id: 4,
                            type: 'security.new-login',
                            audienceType: 'member',
                            audienceId: '2',
                            audienceLabel: 'Linus Torvalds',
                            channels: ['mail', 'database'],
                        },
                        {
                            id: 5,
                            type: 'security.new-login',
                            audienceType: 'member',
                            audienceId: '9',
                            audienceLabel: null,
                            channels: ['mail'],
                        },
                    ],
                },
                {
                    key: 'billing.invoice-overdue',
                    label: 'Invoice overdue',
                    channels: ['mail', 'database'],
                    mandatory: [],
                    requires: 'invoices.viewAny',
                    routes: [],
                },
            ],
        },
    },
    {
        match: /\/comments(\?|$)/,
        data: {
            comments: [
                {
                    id: 1,
                    body: 'This looks great — ship it! 🚀',
                    authorId: 1,
                    authorName: 'Ada Lovelace',
                    authorAvatar: null,
                    parentId: null,
                    createdAt: '2026-06-26T10:00:00Z',
                    edited: false,
                    editable: true,
                    replies: [
                        {
                            id: 2,
                            body: "Agreed. I'll review the tests this afternoon.",
                            authorId: 2,
                            authorName: 'Grace Hopper',
                            authorAvatar: null,
                            parentId: 1,
                            createdAt: '2026-06-26T10:30:00Z',
                            edited: false,
                            editable: false,
                            replies: [],
                        },
                    ],
                },
                {
                    id: 3,
                    body: 'One nit: can we rename this field?',
                    authorId: 2,
                    authorName: 'Grace Hopper',
                    authorAvatar: null,
                    parentId: null,
                    createdAt: '2026-06-26T11:15:00Z',
                    edited: true,
                    editable: false,
                    replies: [],
                },
            ],
        },
    },
    {
        match: /\/sessions$/,
        data: {
            sessions: [
                {
                    id: 'a1',
                    ipAddress: '203.0.113.10',
                    browser: 'Chrome',
                    platform: 'macOS',
                    device: 'desktop',
                    isCurrentDevice: true,
                    lastActive: '2026-06-26T10:00:00Z',
                },
                {
                    id: 'b2',
                    ipAddress: '198.51.100.4',
                    browser: 'Safari',
                    platform: 'iOS',
                    device: 'mobile',
                    isCurrentDevice: false,
                    lastActive: '2026-06-25T18:30:00Z',
                },
                {
                    id: 'c3',
                    ipAddress: '192.0.2.7',
                    browser: 'Firefox',
                    platform: 'Windows',
                    device: 'desktop',
                    isCurrentDevice: false,
                    lastActive: '2026-06-20T09:15:00Z',
                },
            ],
            databaseDriver: true,
            requiresPassword: true,
        },
    },
    {
        match: /\/onboarding$/,
        data: {
            steps: [
                {
                    key: 'verify-email',
                    title: 'Verify your email',
                    description: 'Confirm your address to unlock everything.',
                    ctaLabel: 'Resend',
                    ctaHref: '#',
                    icon: 'mail',
                    completed: true,
                    manual: false,
                },
                {
                    key: 'invite',
                    title: 'Invite a teammate',
                    description: 'Collaboration is better together.',
                    ctaLabel: 'Invite',
                    ctaHref: '#',
                    icon: 'user',
                    completed: false,
                    manual: false,
                },
                {
                    key: 'read-docs',
                    title: 'Read the quickstart',
                    description: null,
                    ctaLabel: null,
                    ctaHref: null,
                    icon: null,
                    completed: false,
                    manual: true,
                },
            ],
            completedCount: 1,
            total: 3,
            complete: false,
            dismissed: false,
        },
    },
    {
        match: /\/report-types$/,
        data: [
            {
                token: 'tok_monthly_invoices',
                label: 'Monthly Invoices',
                description: 'Every invoice issued, with line-item totals.',
                format: 'xlsx',
            },
            {
                token: 'tok_customer_export',
                label: 'Customer Export',
                description:
                    'All customers with contact details and lifetime value.',
                format: 'csv',
            },
            {
                token: 'tok_order_audit',
                label: 'Order Audit Trail',
                description: null,
                format: 'csv',
            },
        ],
    },
    {
        match: /\/report-runs$/,
        data: {
            heading: null,
            description: null,
            poll: null,
            isStriped: false,
            model: 'token',
            columns: [
                col('report', { label: 'Report' }),
                col('status', { label: 'Status', isBadge: true }),
                col('rows', { label: 'Rows', alignment: 'right' }),
                col('percent', { label: 'Progress', type: 'progress' }),
                col('format', { label: 'Format' }),
                col('created', { label: 'Created' }),
            ],
            filters: [],
            recordActions: [],
            toolbarActions: [],
            bulkActions: [],
            footerActions: [],
            records: [
                {
                    id: 1,
                    values: {
                        report: 'Monthly Invoices',
                        status: 'Completed',
                        rows: '4,820',
                        percent: 100,
                        format: 'xlsx',
                        created: '2 minutes ago',
                    },
                    icons: {},
                    iconColors: {},
                    badgeColors: { status: 'success' },
                    progress: { percent: 100 },
                    progressColors: { percent: 'success' },
                    viewProps: {},
                    descriptions: {},
                    recordUrl: null,
                    actions: [
                        {
                            name: 'download',
                            label: 'Download',
                            icon: 'download',
                            iconPosition: 'before',
                            url: '#',
                            shouldOpenInNewTab: false,
                            color: 'primary',
                            size: 'sm',
                            viewType: 'button',
                            shouldClose: false,
                            shouldMarkAsRead: false,
                            shouldMarkAsUnread: false,
                            requiresConfirmation: false,
                            type: 'action',
                            isIconButton: true,
                        },
                    ],
                },
                {
                    id: 2,
                    values: {
                        report: 'Customer Export',
                        status: 'Running',
                        rows: '1,204',
                        percent: 42,
                        format: 'csv',
                        created: '10 minutes ago',
                    },
                    icons: {},
                    iconColors: {},
                    badgeColors: { status: 'info' },
                    progress: { percent: 42 },
                    progressColors: { percent: 'info' },
                    viewProps: {},
                    descriptions: {},
                    recordUrl: null,
                    actions: [
                        {
                            name: 'cancel',
                            label: 'Cancel',
                            icon: 'x',
                            iconPosition: 'before',
                            url: '#',
                            shouldOpenInNewTab: false,
                            color: 'danger',
                            size: 'sm',
                            viewType: 'button',
                            shouldClose: false,
                            shouldMarkAsRead: false,
                            shouldMarkAsUnread: false,
                            requiresConfirmation: true,
                            type: 'action',
                            isIconButton: true,
                        },
                    ],
                },
                {
                    id: 3,
                    values: {
                        report: 'Order Audit Trail',
                        status: 'Failed',
                        rows: '380',
                        percent: null,
                        format: 'csv',
                        created: '1 hour ago',
                    },
                    icons: {},
                    iconColors: {},
                    badgeColors: { status: 'danger' },
                    progress: { percent: null },
                    progressColors: {},
                    viewProps: {},
                    descriptions: {},
                    recordUrl: null,
                    actions: [
                        {
                            name: 'retry',
                            label: 'Retry',
                            icon: 'rotate-ccw',
                            iconPosition: 'before',
                            url: '#',
                            shouldOpenInNewTab: false,
                            color: 'primary',
                            size: 'sm',
                            viewType: 'button',
                            shouldClose: false,
                            shouldMarkAsRead: false,
                            shouldMarkAsUnread: false,
                            requiresConfirmation: false,
                            type: 'action',
                            isIconButton: true,
                        },
                    ],
                },
                {
                    id: 4,
                    values: {
                        report: 'Monthly Invoices',
                        status: 'Cancelled',
                        rows: '92',
                        percent: null,
                        format: 'xlsx',
                        created: 'Yesterday',
                    },
                    icons: {},
                    iconColors: {},
                    badgeColors: { status: 'gray' },
                    progress: { percent: null },
                    progressColors: {},
                    viewProps: {},
                    descriptions: {},
                    recordUrl: null,
                    actions: [
                        {
                            name: 'retry',
                            label: 'Retry',
                            icon: 'rotate-ccw',
                            iconPosition: 'before',
                            url: '#',
                            shouldOpenInNewTab: false,
                            color: 'primary',
                            size: 'sm',
                            viewType: 'button',
                            shouldClose: false,
                            shouldMarkAsRead: false,
                            shouldMarkAsUnread: false,
                            requiresConfirmation: false,
                            type: 'action',
                            isIconButton: true,
                        },
                    ],
                },
            ],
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
            reorderable: false,
            savedViewsKey: null,
        },
    },
    {
        match: /\/report-schedules$/,
        data: {
            heading: null,
            description: null,
            poll: null,
            isStriped: false,
            model: 'token',
            columns: [
                col('report', { label: 'Report' }),
                col('frequency', { label: 'Frequency' }),
                col('enabled', { label: 'Enabled', type: 'toggle-input' }),
                col('next_run_at', { label: 'Next run' }),
                col('last_run_at', { label: 'Last run' }),
            ],
            filters: [],
            recordActions: [],
            toolbarActions: [],
            bulkActions: [],
            footerActions: [],
            records: [
                {
                    id: 1,
                    values: {
                        report: 'Monthly Invoices',
                        frequency: 'monthly',
                        enabled: true,
                        next_run_at: 'Aug 1, 2026',
                        last_run_at: 'Jul 1, 2026',
                    },
                    icons: {},
                    iconColors: {},
                    badgeColors: {},
                    progress: {},
                    progressColors: {},
                    viewProps: {},
                    descriptions: {},
                    recordUrl: null,
                    actions: [],
                },
                {
                    id: 2,
                    values: {
                        report: 'Customer Export',
                        frequency: 'weekly',
                        enabled: true,
                        next_run_at: 'Jul 19, 2026',
                        last_run_at: 'Jul 12, 2026',
                    },
                    icons: {},
                    iconColors: {},
                    badgeColors: {},
                    progress: {},
                    progressColors: {},
                    viewProps: {},
                    descriptions: {},
                    recordUrl: null,
                    actions: [],
                },
            ],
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
            reorderable: false,
            savedViewsKey: null,
        },
    },
    {
        // A simple resource's View/Edit modal, with the record reference.
        match: /\/_kinetix\/tables\/record\/resolve$/,
        data: {
            form: {
                schema: [
                    { type: 'text-input', name: 'customer', label: 'Customer' },
                ],
                data: { customer: 'Acme Inc.' },
                rules: {},
                operation: 'edit',
            },
            infolist: {
                columns: 1,
                schema: [
                    {
                        type: 'text',
                        name: 'customer',
                        label: 'Customer',
                        state: 'Acme Inc.',
                    },
                ],
            },
            reference: {
                visible: '6PZW',
                position: 'end',
                label: 'Order',
                copy: 'Order: 01JD8XKQ4M7T2R9VBN3C5H6PZW',
            },
        },
    },
    {
        match: /\/tables\/relations\/record\/resolve$/,
        data: {
            form: {
                schema: [{ type: 'text-input', name: 'title', label: 'Title' }],
                data: { title: 'Ship the audit' },
                rules: {},
                operation: 'edit',
            },
            infolist: {
                columns: 1,
                schema: [
                    {
                        type: 'text',
                        name: 'title',
                        label: 'Title',
                        state: 'Ship the audit',
                    },
                ],
            },
        },
    },
    {
        match: /\/tables\/relations\/(attachable|associable)$/,
        data: {
            options: [
                { id: 1, label: 'php' },
                { id: 2, label: 'vue' },
            ],
        },
    },
    {
        match: /\/tables\/relations\/(attach|detach|associate|dissociate)$/,
        data: { status: 'success' },
    },
];

export async function kinetixFetch<T = unknown>(
    url: string,
    init?: { method?: string; body?: unknown },
): Promise<T | null> {
    // Recorded so browser (Playwright) assertions can verify which endpoint a
    // click actually fired, with what payload.
    const g = globalThis as unknown as {
        __kinetixCalls?: Array<{ url: string; body: unknown; hit: boolean }>;
    };
    const hit = fixtures.find((f) => f.match.test(url));

    (g.__kinetixCalls ??= []).push({
        url,
        body: init?.body ?? null,
        hit: hit !== undefined,
    });

    return (hit ? (hit.data as T) : null) ?? null;
}

export function isKinetixFetchError(error: unknown): boolean {
    return (
        error instanceof Error &&
        typeof (error as { status?: unknown }).status === 'number'
    );
}

export function isKinetixAbort(error: unknown): boolean {
    return error instanceof DOMException && error.name === 'AbortError';
}

export function kinetixRoutePrefix(): string {
    return '_kinetix';
}

export function xsrfToken(): string {
    return 'gallery-stub-token';
}

/**
 * A realistic grouped catalog for the role editor specimens: long enough that
 * the matrix scrolls under the pinned name field, bulk bar and footer.
 */
function galleryPermissionCatalog() {
    const crud = ['viewAny', 'view', 'create', 'update', 'delete'];
    const ability = (module: string, key: string, label = key) => ({
        key,
        label,
        permission: `${module}.${key}`,
    });
    const feature = (
        group: string,
        name: string,
        label: string,
        keys: string[] = crud,
        custom: [string, string][] = [],
    ) => ({
        name,
        label,
        group,
        abilities: [
            ...keys.map((key) => ability(name, key)),
            ...custom.map(([key, text]) => ability(name, key, text)),
        ],
    });

    return [
        feature('Administration', 'users', 'Users', [...crud, 'restore']),
        feature('Administration', 'roles', 'Roles', crud),
        feature('Administration', 'teams', 'Teams', crud),
        feature('Administration', 'settings', 'Settings', ['access']),
        feature('Administration', 'audit', 'Audit log', ['viewAny', 'view']),
        feature(
            'Sales',
            'orders',
            'Orders',
            ['viewAny', 'view', 'update'],
            [
                ['refund', 'Refund'],
                ['export', 'Export'],
            ],
        ),
        feature('Sales', 'customers', 'Customers', [...crud, 'forceDelete']),
        feature('Sales', 'invoices', 'Invoices', crud, [['send', 'Send']]),
        feature('Sales', 'products', 'Products', [...crud, 'deleteAny']),
        feature('Sales', 'coupons', 'Coupons', crud),
        feature('Insights', 'reports', 'Reports', ['viewAny', 'create']),
        feature('Insights', 'dashboards', 'Dashboards', ['access']),
    ];
}

/**
 * A members directory with every state the list explains: active, pending,
 * an expired invitation, a revoked member, and one holding a role the picker
 * no longer offers (admin).
 */
function galleryMembers() {
    const member = (
        id: number,
        email: string,
        name: string | null,
        role: string,
        status: 'active' | 'pending' | 'revoked',
        dates: {
            invitedAt: string;
            activatedAt?: string;
            expiresAt?: string;
            expired?: boolean;
        },
    ) => ({
        id,
        email,
        identifier: email,
        name,
        role,
        status,
        expired: dates.expired ?? false,
        activatedAt: dates.activatedAt ?? null,
        expiresAt: dates.expiresAt ?? null,
        invitedAt: dates.invitedAt,
    });

    return [
        member(1, 'ada@example.com', 'Ada Lovelace', 'editor', 'active', {
            invitedAt: '2026-06-08T09:00:00Z',
            activatedAt: '2026-06-10T09:00:00Z',
        }),
        member(2, 'grace@example.com', null, 'viewer', 'pending', {
            invitedAt: '2026-10-25T10:00:00Z',
            expiresAt: '2026-10-28T10:00:00Z',
        }),
        member(3, 'linus@example.com', 'Linus Torvalds', 'admin', 'active', {
            invitedAt: '2026-03-02T09:00:00Z',
            activatedAt: '2026-03-02T11:30:00Z',
        }),
        member(
            4,
            'margaret@example.com',
            'Margaret Hamilton',
            'billing',
            'active',
            {
                invitedAt: '2026-08-14T09:00:00Z',
                activatedAt: '2026-08-15T08:12:00Z',
            },
        ),
        member(5, 'alan@example.com', null, 'support-agent', 'pending', {
            invitedAt: '2026-10-01T09:00:00Z',
            expiresAt: '2026-10-04T09:00:00Z',
            expired: true,
        }),
        member(6, 'ken@example.com', 'Ken Thompson', 'viewer', 'revoked', {
            invitedAt: '2026-02-11T09:00:00Z',
            activatedAt: '2026-02-12T09:00:00Z',
        }),
        member(
            7,
            'barbara@example.com',
            'Barbara Liskov',
            'support-agent',
            'active',
            {
                invitedAt: '2026-09-20T09:00:00Z',
                activatedAt: '2026-09-21T16:40:00Z',
            },
        ),
    ];
}
