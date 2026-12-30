import fs from 'node:fs';
import path from 'node:path';
import { parse } from '@vue/compiler-sfc';
import { describe, expect, it } from 'vitest';

/**
 * A control's hint is a KinetixTooltip (or, on table rows, the
 * KinetixSharedTooltip), never the browser's `title`: that one is slow,
 * unstyled and never shows on keyboard focus. And since the tooltip is for
 * sighted people, an icon-only control always has its `aria-label`.
 *
 * `title` stays fine as a component's own prop (a modal's heading) and on
 * plain text that may be cut off.
 */

/** Icon-only controls that need no hint, and why. */
const WITHOUT_HINT: Record<string, string> = {
    'KinetixEventCalendar.vue': 'empty hour slots: the axis shows the hour',
    'KinetixFieldHelp.vue': 'hover opens the help itself',
    'KinetixRating.vue': 'the stars are the value',
    'Lightbox/LightboxThumbnails.vue': 'the picture itself',
    'Media/MediaLibraryTile.vue': 'the preview, with the file name under it',
};

/** Parts whose controls use the shared tooltip of the component around them. */
const HOSTED_BY: Record<string, string[]> = {
    'Inbox/KinetixInboxBubble.vue': ['Inbox/KinetixInboxThread.vue'],
    'KinetixDataTable.vue': ['KinetixTable.vue'],
    'KinetixNotificationItem.vue': ['KinetixNotificationDrawer.vue'],
    'Lightbox/LightboxToolbar.vue': ['KinetixLightbox.vue'],
    'Media/MediaLibraryTile.vue': ['KinetixMediaLibrary.vue'],
    'NotificationRouting/KinetixNotificationRecipientsPreview.vue': [
        'KinetixNotificationRouting.vue',
    ],
    'Table/KinetixTablePagination.vue': ['KinetixTable.vue'],
    'Table/cells/TextCell.vue': ['KinetixTable.vue'],
};

const componentsDir = path.resolve(__dirname, '../../resources/js/components');

const CONTROLS = new Set([
    'button',
    'a',
    'Link',
    'KinetixButton',
    'ToolbarButton',
    'CalendarNext',
    'CalendarPrev',
    'DialogClose',
    'DropdownMenuTrigger',
    'PopoverTrigger',
    'RangeCalendarNext',
    'RangeCalendarPrev',
]);

const vueFiles = (dir: string): string[] =>
    fs.readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
        const full = path.join(dir, entry.name);

        if (entry.isDirectory()) {
            return vueFiles(full);
        }

        return entry.name.endsWith('.vue') ? [full] : [];
    });

// Template AST node types: 1 element, 2 text, 5 interpolation; props: 6
// attribute, 7 directive.
const prop = (node: any, name: string): boolean =>
    node.props.some(
        (p: any) =>
            (p.type === 6 && p.name === name) ||
            (p.type === 7 && p.name === 'bind' && p.arg?.content === name),
    );

/** Visible text (or a slot that may bring it) or an image with its `alt`. */
const saysSomething = (node: any): boolean => {
    if (node.type === 2) {
        return node.content.trim() !== '';
    }

    const hidden = node.props?.some(
        (p: any) => p.name === 'class' && p.value?.content.includes('sr-only'),
    );

    if (hidden) {
        return false;
    }

    return (
        node.type === 5 ||
        (node.type === 1 &&
            (node.tag === 'slot' ||
                (node.tag === 'img' && prop(node, 'alt')) ||
                node.props.some(
                    (p: any) =>
                        p.type === 7 && ['html', 'text'].includes(p.name),
                ) ||
                node.children.some(saysSomething)))
    );
};

interface Control {
    at: string;
    file: string;
    node: any;
    /** Inside a KinetixTooltip. */
    wrapped: boolean;
}

const controls = vueFiles(componentsDir).flatMap((file) => {
    const ast = parse(fs.readFileSync(file, 'utf8')).descriptor.template?.ast;
    const found: Control[] = [];

    const name = path.relative(componentsDir, file);

    const visit = (node: any, wrapped: boolean): void => {
        if (node.type === 1 && CONTROLS.has(node.tag)) {
            found.push({
                at: `${name}:${node.loc.start.line}`,
                file: name,
                node,
                wrapped,
            });
        }

        node.children?.forEach?.((child: any) =>
            visit(child, wrapped || node.tag === 'KinetixTooltip'),
        );
    };

    ast?.children.forEach((child) => visit(child, false));

    return found;
});

/** The control shows an icon and nothing else (`as-child` renders its child). */
const isIconOnly = ({ node }: Control): boolean =>
    !node.children.some(saysSomething) &&
    !prop(node, 'as-child') &&
    !prop(node, 'aria-hidden') &&
    node.children.some((child: any) => child.type === 1);

describe('icon buttons', () => {
    it('finds the controls', () => {
        expect(controls.length).toBeGreaterThan(200);
    });

    it('never hint with the native title', () => {
        expect(
            controls.filter(({ node }) => prop(node, 'title')).map((c) => c.at),
        ).toEqual([]);
    });

    it('have an accessible name when they show only an icon', () => {
        expect(
            controls
                .filter(
                    ({ node }) =>
                        !node.children.some(saysSomething) &&
                        !prop(node, 'aria-label') &&
                        !prop(node, 'aria-labelledby') &&
                        !prop(node, 'as-child') &&
                        !prop(node, 'aria-hidden'),
                )
                .map((c) => c.at),
        ).toEqual([]);
    });

    it('show their name in a Kinetix tooltip', () => {
        expect(
            controls
                .filter(isIconOnly)
                .filter(
                    ({ file, node, wrapped }) =>
                        !wrapped &&
                        !prop(node, 'data-kinetix-tooltip') &&
                        !(file in WITHOUT_HINT),
                )
                .map((c) => c.at),
        ).toEqual([]);
    });

    it('have a shared tooltip around them when they rely on one', () => {
        const read = (file: string): string =>
            fs.readFileSync(path.join(componentsDir, file), 'utf8');
        const relying = new Set(
            controls
                .filter(({ node }) => prop(node, 'data-kinetix-tooltip'))
                .map((c) => c.file),
        );

        expect(relying.size).toBeGreaterThan(15);

        for (const file of relying) {
            for (const host of HOSTED_BY[file] ?? [file]) {
                expect(read(host), `${file} in ${host}`).toContain(
                    '<KinetixSharedTooltip',
                );
            }
        }
    });
});
