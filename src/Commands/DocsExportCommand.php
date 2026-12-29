<?php

declare(strict_types=1);

namespace Happones\Kinetix\Commands;

use Happones\Kinetix\Docs\OpenApi\ApiReferences;
use Happones\Kinetix\Docs\OpenApi\Exports\ReferenceExports;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Output\OutputInterface;

class DocsExportCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'kinetix:docs-export {section? : The API reference section; not needed when there is only one}
        {--format=postman : postman or openapi}
        {--language= : The language of the collection; default: the app\'s}
        {--output= : The file to write; without it, the JSON is printed}';

    /**
     * @var string
     */
    protected $description = 'Write your API reference as a Postman collection or an OpenAPI document';

    public function handle(ReferenceExports $exports, ApiReferences $references): int
    {
        $format = (string) $this->option('format');

        if (! in_array($format, ReferenceExports::FORMATS, true)) {
            return $this->fail_("[{$format}] is not a format. Use ".implode(' or ', ReferenceExports::FORMATS).'.');
        }

        $sections = array_keys($references->all());
        $section  = $this->argument('section') ?? (count($sections) === 1 ? $sections[0] : null);

        if (! is_string($section) || ! in_array($section, $sections, true)) {
            return $this->fail_($sections === [] ? 'No API reference section: set kinetix.docs.openapi.' : 'Name the section: '.implode(', ', $sections).'.');
        }

        $file = $exports->make($section, $format, $this->option('language'));

        if ($file === null) {
            $reference = $references->get($section);

            return $this->fail_("[{$section}] ".($reference !== null ? $references->problem($reference) : 'has no document.'));
        }

        $output = $this->option('output');

        if (! is_string($output) || $output === '') {
            $this->output->writeln($file['content'], OutputInterface::OUTPUT_RAW);

            return self::SUCCESS;
        }

        File::ensureDirectoryExists(dirname($output));
        File::put($output, $file['content']."\n");
        $this->info("[{$section}] written to {$output}");

        return self::SUCCESS;
    }

    private function fail_(string $message): int
    {
        $this->error($message);

        return self::FAILURE;
    }
}
