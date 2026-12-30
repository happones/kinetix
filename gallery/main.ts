import { createPinia } from 'pinia';
import { createApp, defineComponent, h } from 'vue';
import { createI18n } from 'vue-i18n';
import { Toaster } from 'vue-sonner';
import { registerKinetixFlowEditor } from '@/composables/useKinetixFlowEngine';
import { registerKinetixTiptap } from '@/composables/useKinetixRichEditorEngine';
import enMessages from './messages.en.json';
import { specimens } from './specimens';
import './app.css';

// The Tiptap engine is host-registered (see useKinetixRichEditorEngine); the
// gallery acts as the host so the rich-editor-tiptap specimen renders live.
registerKinetixTiptap(async () => ({
    core: await import('@tiptap/core'),
    starterKit: await import('@tiptap/starter-kit'),
}));

// Vue Flow too (the flow editor's canvas), with its stylesheets.
registerKinetixFlowEditor(async () => {
    await Promise.all([
        import('@vue-flow/core/dist/style.css'),
        import('@vue-flow/core/dist/theme-default.css'),
        import('@vue-flow/controls/dist/style.css'),
        import('@vue-flow/minimap/dist/style.css'),
    ]);

    return {
        core: await import('@vue-flow/core'),
        background: await import('@vue-flow/background'),
        controls: await import('@vue-flow/controls'),
        minimap: await import('@vue-flow/minimap'),
    };
});

const params = new URLSearchParams(location.search);
const name = params.get('s') ?? specimens[0].name;
const theme = params.get('theme') ?? 'light';

if (theme === 'dark') {
    document.documentElement.classList.add('dark');
}

const specimen = specimens.find((s) => s.name === name) ?? specimens[0];

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    fallbackWarn: false,
    messages: { en: enMessages as Record<string, string> },
});

const Frame = defineComponent({
    name: 'GalleryFrame',
    setup() {
        const mounted = h(
            specimen.component as any,
            specimen.props ?? {},
            specimen.slots ?? {},
        );

        // Components that aren't already a card render inside one so the screenshot
        // shows them with realistic in-app chrome.
        const body =
            specimen.frame === 'card'
                ? h(
                      'div',
                      {
                          class: 'rounded-xl border border-border bg-card p-6 shadow-sm',
                      },
                      [mounted],
                  )
                : mounted;

        return () =>
            h(
                'div',
                {
                    // The screenshot script crops to #specimen.
                    id: 'specimen',
                    // A specimen that is a whole page has the whole screen.
                    style:
                        specimen.frame === 'page'
                            ? { width: '100vw' }
                            : {
                                  width: `${specimen.width ?? 600}px`,
                                  padding: '32px',
                                  background: 'hsl(var(--background))',
                              },
                },
                [body],
            );
    },
});

const app = createApp({
    render: () =>
        h('div', { style: 'display:inline-block' }, [h(Frame), h(Toaster)]),
});
app.use(i18n);
// Store-backed components (the notification trigger reads its unread count from
// a Pinia store) need one too.
app.use(createPinia());
app.mount('#app');
