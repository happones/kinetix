<?php

declare(strict_types=1);

namespace Happones\Kinetix\Commands;

use Happones\Kinetix\Docs\DocsManager;
use Happones\Kinetix\Docs\OpenApi\ApiReferences;
use Happones\Kinetix\Docs\OpenApi\ReferenceTranslations;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class DocsTranslateCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'kinetix:docs-translate {locale : The language to translate to, such as es}
        {--section=* : Only these API reference sections}';

    /**
     * @var string
     */
    protected $description = 'Write the texts of your API reference that a language is missing, ready to translate';

    public function handle(DocsManager $docs, ApiReferences $references): int
    {
        $locale = (string) $this->argument('locale');

        if (preg_match('/^[A-Za-z]{2,3}([_-][A-Za-z0-9]+)*$/', $locale) !== 1) {
            $this->error("[{$locale}] is not a language code.");

            return self::FAILURE;
        }

        $only  = array_filter((array) $this->option('section'));
        $found = array_filter($references->all(), static fn (string $section): bool => $only === [] || in_array($section, $only, true), ARRAY_FILTER_USE_KEY);

        if ($found === []) {
            $this->error('No API reference section to translate: set kinetix.docs.openapi.');

            return self::FAILURE;
        }

        $failed = false;

        foreach ($found as $section => $reference) {
            $document = $references->document($reference);

            if ($document === null) {
                $this->error("[{$section}] ".$references->problem($reference));
                $failed = true;

                continue;
            }

            $path = ReferenceTranslations::path($docs->path(), $locale, $section);
            $held = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];

            // Someone's work: never written over because of a stray comma.
            if (! is_array($held)) {
                $this->error("[{$section}] {$path} is not valid JSON. Fix it and run this again.");
                $failed = true;

                continue;
            }

            $texts   = $document->texts();
            $added   = array_values(array_filter($texts, static fn (string $text): bool => ! array_key_exists($text, $held)));
            $missing = ReferenceTranslations::read($path)->missing($texts);
            $unused  = count(array_diff(array_map('strval', array_keys($held)), $texts));

            if ($added !== []) {
                File::ensureDirectoryExists(dirname($path));
                File::put($path, json_encode($held + array_fill_keys($added, ''), JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n");
            }

            $this->info("[{$section}] ".count($missing).' of '.count($texts)." text(s) to translate in {$path}".($unused > 0 ? " ({$unused} no longer used)" : ''));
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
