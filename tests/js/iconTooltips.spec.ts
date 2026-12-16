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
const componentsDir = path.resolve(__dirname, '../../resources/js/components');

const CONTROLS = new Set([
    'button',
    'a',
    'Link',
    'KinetixButton',
    'ToolbarButton',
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

const controls = vueFiles(componentsDir).flatMap((file) => {
    const ast = parse(fs.readFileSync(file, 'utf8')).descriptor.template?.ast;
    const found: { at: string; node: any }[] = [];

    const visit = (node: any): void => {
        if (node.type === 1 && CONTROLS.has(node.tag)) {
            found.push({
                at: `${path.relative(componentsDir, file)}:${node.loc.start.line}`,
                node,
            });
        }

        node.children?.forEach?.(visit);
    };

    ast?.children.forEach(visit);

    return found;
});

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
                        !prop(node, 'aria-hidden'),
                )
                .map((c) => c.at),
        ).toEqual([]);
    });
});
