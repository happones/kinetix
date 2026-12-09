<?php

declare(strict_types=1);

namespace Happones\Kinetix\Help;

/**
 * A discovered help article's metadata for ONE locale (the body is read lazily
 * at render time). `locale` is the language the served file is actually
 * written in and `isFallback` says whether that differs from the requested
 * one — so the UI can mark, warn about, or hide untranslated articles instead
 * of silently showing the wrong language. The discovery pass is cached as
 * {@see toArray()} arrays, never as objects: Laravel 13 apps default to
 * `cache.serializable_classes => false`, which turns a cached object into an
 * incomplete class on the next request.
 */
final class HelpArticle
{
    public function __construct(
        public readonly string $slug,
        public readonly string $title,
        public readonly ?string $group,
        public readonly ?string $icon,
        public readonly int $order,
        public readonly ?string $permission,
        public readonly string $excerpt,
        public readonly string $locale = '',
        public readonly bool $isFallback = false,
    ) {}

    /**
     * The summary shape shipped to the frontend (never includes `permission`).
     *
     * @return array{slug: string, title: string, group: ?string, icon: ?string, excerpt: string, locale: string, isFallback: bool}
     */
    public function toSummary(): array
    {
        return [
            'slug'       => $this->slug,
            'title'      => $this->title,
            'group'      => $this->group,
            'icon'       => $this->icon,
            'excerpt'    => $this->excerpt,
            'locale'     => $this->locale,
            'isFallback' => $this->isFallback,
        ];
    }

    /**
     * Every field, as plain values a cache store can hold under any
     * `cache.serializable_classes` setting.
     *
     * @return array{slug: string, title: string, group: ?string, icon: ?string, order: int, permission: ?string, excerpt: string, locale: string, isFallback: bool}
     */
    public function toArray(): array
    {
        return [
            'slug'       => $this->slug,
            'title'      => $this->title,
            'group'      => $this->group,
            'icon'       => $this->icon,
            'order'      => $this->order,
            'permission' => $this->permission,
            'excerpt'    => $this->excerpt,
            'locale'     => $this->locale,
            'isFallback' => $this->isFallback,
        ];
    }

    /**
     * The article {@see toArray()} described, or null when the array is not
     * one it produced (an entry written by an older version, a corrupt one).
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): ?self
    {
        foreach (['slug', 'title', 'excerpt', 'locale'] as $key) {
            if (! is_string($data[$key] ?? null)) {
                return null;
            }
        }

        foreach (['group', 'icon', 'permission'] as $key) {
            if (isset($data[$key]) && ! is_string($data[$key])) {
                return null;
            }
        }

        if (! is_int($data['order'] ?? null) || ! is_bool($data['isFallback'] ?? null)) {
            return null;
        }

        return new self(
            slug: $data['slug'],
            title: $data['title'],
            group: $data['group'] ?? null,
            icon: $data['icon']   ?? null,
            order: $data['order'],
            permission: $data['permission'] ?? null,
            excerpt: $data['excerpt'],
            locale: $data['locale'],
            isFallback: $data['isFallback'],
        );
    }
}
