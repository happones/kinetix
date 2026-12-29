<script setup lang="ts">
import { computed, ref } from 'vue';
import KinetixMarkdownContent from '../KinetixMarkdownContent.vue';

/**
 * The body of an API reference page: the same server-rendered content as any
 * docs page (copy buttons, tabs, callouts), laid out with each endpoint's
 * code beside its text when there is room, below it when there isn't.
 */
defineProps<{ html: string; as?: 'div' | 'article' | 'section' }>();

const content = ref<InstanceType<typeof KinetixMarkdownContent> | null>(null);

defineExpose({ el: computed(() => content.value?.el ?? null) });
</script>

<template>
    <KinetixMarkdownContent ref="content" :html="html" :as="as" />
</template>

<style>
/* Global like the markdown's own: the body is v-html. Namespaced under .kx-api. */
.kx-api {
    container-type: inline-size;
}
.kinetix-markdown .kx-api h2 {
    margin-top: 0;
    padding-bottom: 0;
    border-bottom: 0;
}
.kinetix-markdown .kx-api-op {
    display: grid;
    gap: 1.5rem;
    padding: 2.5rem 0;
    border-top: 1px solid var(--kx-md-border);
}
.kinetix-markdown .kx-api-op:first-child {
    padding-top: 0;
    border-top: 0;
}
.kx-api-main,
.kx-api-code {
    min-width: 0;
}
@container (min-width: 50rem) {
    .kinetix-markdown .kx-api-op {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 2.5rem;
    }
    .kx-api-code {
        position: sticky;
        top: calc(var(--kinetix-sticky-top, 0px) + 1rem);
        align-self: start;
    }
}

/* The endpoint: method, path, copy */
.kinetix-markdown .kx-api-endpoint {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    margin: 0.75rem 0 1rem;
    padding: 0.125rem 0.25rem 0.125rem 0.625rem;
    border: 1px solid var(--kx-md-border);
    border-radius: 0.5rem;
    background: var(--kx-md-muted);
}
.kinetix-markdown .kx-api-endpoint code {
    flex: 1;
    min-width: 0;
    padding: 0;
    background: none;
    font-size: 0.8125rem;
    color: var(--kx-md-fg);
}
.kinetix-markdown .kx-api-endpoint var {
    font-style: normal;
    color: var(--kx-md-primary);
}
.kinetix-markdown .kx-api-method {
    --kx-api-color: var(--kx-md-muted-fg);
    flex-shrink: 0;
    font-family: ui-monospace, monospace;
    font-size: 0.6875rem;
    font-weight: 700;
    color: var(--kx-api-color);
}
.kinetix-markdown .kx-api-method:is([data-method='get'], [data-method='head']) {
    --kx-api-color: var(--kx-md-info);
}
.kinetix-markdown .kx-api-method[data-method='post'] {
    --kx-api-color: var(--kx-md-success);
}
.kinetix-markdown
    .kx-api-method:is([data-method='put'], [data-method='patch']) {
    --kx-api-color: var(--kx-md-warning);
}
.kinetix-markdown .kx-api-method[data-method='delete'] {
    --kx-api-color: var(--kx-md-destructive);
}

.kinetix-markdown .kx-api-try {
    flex-shrink: 0;
    min-height: 1.75rem;
    margin: 0.125rem 0;
    padding: 0 0.625rem;
    border: 1px solid var(--kx-md-border);
    border-radius: 0.375rem;
    background: var(--kx-md-bg, transparent);
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--kx-md-fg);
    cursor: pointer;
}
.kinetix-markdown .kx-api-try:hover {
    border-color: currentcolor;
}
.kinetix-markdown .kx-api-try:focus-visible {
    outline: 2px solid var(--kx-md-ring);
    outline-offset: 2px;
}

/* Titles inside an endpoint */
.kinetix-markdown .kx-api-title,
.kinetix-markdown .kx-api-code-title {
    margin: 1.75rem 0 0;
    padding-bottom: 0.5rem;
    font-size: 0.875rem;
    font-weight: 600;
    line-height: 1.4;
    color: var(--kx-md-fg);
}
.kinetix-markdown .kx-api-title code {
    font-weight: 400;
}
.kinetix-markdown .kx-api-code-title {
    margin-top: 0;
    font-size: 0.75rem;
    color: var(--kx-md-muted-fg);
}
.kinetix-markdown .kx-api-auth,
.kinetix-markdown .kx-api-version {
    font-size: 0.875rem;
}
.kinetix-markdown .kx-api-code pre {
    max-height: 28rem;
    overflow: auto;
}

/* Fields */
.kinetix-markdown .kx-api-fields {
    margin: 0;
    padding: 0;
    border-top: 1px solid var(--kx-md-border);
}
.kinetix-markdown .kx-api-fields > li {
    margin: 0;
    padding: 0.75rem 0;
    list-style: none;
    border-bottom: 1px solid var(--kx-md-border);
}
.kinetix-markdown .kx-api-fields > li:last-child {
    border-bottom: 0;
}
.kinetix-markdown .kx-api-field {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 0.25rem 0.5rem;
}
.kinetix-markdown .kx-api-field code {
    padding: 0;
    background: none;
    font-weight: 600;
    color: var(--kx-md-fg);
}
.kinetix-markdown .kx-api-type {
    font-size: 0.75rem;
    color: var(--kx-md-muted-fg);
}
.kinetix-markdown .kx-api-required {
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--kx-md-warning);
}
.kinetix-markdown .kx-api-fields :is(p, ul) {
    font-size: 0.875rem;
    line-height: 1.6;
}
.kinetix-markdown .kx-api-fields .kx-api-text {
    margin-top: 0.25rem;
}
.kinetix-markdown .kx-api-fields .kx-api-text > :last-child,
.kinetix-markdown .kx-api-limits {
    margin-bottom: 0;
}
.kinetix-markdown .kx-api-limits {
    margin-top: 0.25rem;
}
.kinetix-markdown .kx-api-children {
    margin-top: 0.5rem;
    border: 1px solid var(--kx-md-border);
    border-radius: 0.5rem;
}
.kinetix-markdown .kx-api-children > summary {
    padding: 0.375rem 0.75rem;
    font-size: 0.75rem;
    color: var(--kx-md-muted-fg);
    cursor: pointer;
}
.kinetix-markdown .kx-api-children > summary:hover {
    color: var(--kx-md-fg);
}
.kinetix-markdown .kx-api-children > .kx-api-fields {
    padding: 0 0.75rem;
}
/* Which field it opens: said to a screen reader, seen right above. */
.kx-api-of {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip-path: inset(50%);
    white-space: nowrap;
}

/* Responses */
.kinetix-markdown .kx-api-response {
    border-top: 1px solid var(--kx-md-border);
    font-size: 0.875rem;
    color: var(--kx-md-muted-fg);
}
.kinetix-markdown div.kx-api-response,
.kinetix-markdown .kx-api-response > summary {
    padding: 0.625rem 0;
}
.kinetix-markdown div.kx-api-response {
    padding-left: 1rem;
}
.kinetix-markdown .kx-api-response > summary {
    cursor: pointer;
}
.kinetix-markdown .kx-api-response > .kx-api-fields {
    margin-left: 1rem;
}
.kinetix-markdown .kx-api-status {
    display: inline-block;
    margin-right: 0.5rem;
    font-family: ui-monospace, monospace;
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--kx-md-muted-fg);
}
.kinetix-markdown .kx-api-status[data-status='2'] {
    color: var(--kx-md-success);
}
.kinetix-markdown .kx-api-status[data-status='4'] {
    color: var(--kx-md-warning);
}
.kinetix-markdown .kx-api-status[data-status='5'] {
    color: var(--kx-md-destructive);
}
.kinetix-markdown .kx-api summary:focus-visible {
    outline: 2px solid var(--kx-md-ring);
    outline-offset: 2px;
    border-radius: 0.25rem;
}

/* The landing page's endpoints, by resource */
.kinetix-markdown .kx-api-resources {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 19rem), 1fr));
    gap: 1rem;
    margin-top: 1rem;
}
.kinetix-markdown .kx-api-resource {
    padding: 1rem;
    border: 1px solid var(--kx-md-border);
    border-radius: 0.75rem;
}
.kinetix-markdown .kx-api-resource-name {
    margin-bottom: 0.5rem;
    font-weight: 600;
}
.kinetix-markdown .kx-api-resource ul {
    margin: 0;
    padding: 0;
}
.kinetix-markdown .kx-api-resource li {
    margin: 0;
    list-style: none;
}
.kinetix-markdown .kx-api-resource a:not(.kx-md-anchor) {
    color: var(--kx-md-fg);
    text-decoration: none;
}
.kinetix-markdown .kx-api-resource a:hover {
    text-decoration: underline;
}
.kinetix-markdown .kx-api-resource li a {
    display: flex;
    align-items: baseline;
    gap: 0.5rem;
    padding: 0.25rem 0;
    font-size: 0.875rem;
    line-height: 1.4;
}
.kinetix-markdown .kx-api-resource .kx-api-method {
    width: 3.25rem;
}
</style>
