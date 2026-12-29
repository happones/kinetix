<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi;

/**
 * One `kinetix.docs.openapi` entry: a docs section written from an API's
 * document — a file, or what Scramble generates — and how to show it.
 *
 * @internal
 */
final readonly class ApiReference
{
    /**
     * @param array<int, string>      $include
     * @param array<int, string>      $exclude
     * @param array<int, string>|null $samples   null: `docs.reference.samples`
     * @param array<int, string>|null $downloads null: `docs.reference.downloads`
     * @param bool|null               $console   null: `docs.reference.console`
     */
    public function __construct(
        public string $section,
        public ?string $file = null,
        public ?string $scramble = null,
        public array $include = [],
        public array $exclude = [],
        public ?string $title = null,
        public string $group = '',
        public ?string $locale = null,
        public ?string $can = null,
        public ?array $samples = null,
        public ?array $downloads = null,
        public ?bool $console = null,
    ) {}

    public static function fromConfig(string $section, mixed $entry): ?self
    {
        $entry    = is_string($entry) ? ['spec' => $entry] : (array) $entry;
        $text     = static fn (string $key): ?string => is_string($entry[$key] ?? null) && $entry[$key] !== '' ? $entry[$key] : null;
        $list     = static fn (string $key): array => array_values(array_filter((array) ($entry[$key] ?? []), 'is_string'));
        $file     = $text('spec');
        $scramble = ($entry['scramble'] ?? null) === true ? 'default' : $text('scramble');

        if ($file === null && $scramble === null) {
            return null;
        }

        return new self(
            section: $section,
            file: $file === null || str_starts_with($file, '/') ? $file : base_path($file),
            scramble: $scramble,
            include: $list('include'),
            exclude: $list('exclude'),
            title: $text('title'),
            group: $text('group') ?? '',
            locale: $text('locale'),
            // Not a name of an ability: nobody passes, rather than everybody.
            can: array_key_exists('can', $entry) && $entry['can'] !== null ? ($text('can') ?? 'kinetix.docs.invalid-ability') : null,
            samples: isset($entry['samples']) ? $list('samples') : null,
            // `false`, like an empty list: none.
            downloads: isset($entry['downloads']) && $entry['downloads'] !== true ? $list('downloads') : null,
            console: isset($entry['console']) ? (bool) $entry['console'] : null,
        );
    }

    /**
     * Where the document comes from: a path, or `scramble:default`.
     */
    public function source(): string
    {
        return $this->file ?? 'scramble:'.$this->scramble;
    }

    /**
     * What this entry publishes of its document. Scramble reads the app's
     * routes, internal ones too, so nothing of it goes out unlisted; a file
     * is already what its author chose to write down.
     */
    public function filter(OpenApiDocument $document): OpenApiDocument
    {
        $include = $this->include === [] && $this->file !== null ? ['*'] : $this->include;

        return $include === ['*'] && $this->exclude === [] ? $document : $document->only($include, $this->exclude);
    }
}
