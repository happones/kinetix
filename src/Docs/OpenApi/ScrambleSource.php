<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi;

use Closure;
use Dedoc\Scramble\Generator;
use Dedoc\Scramble\Scramble;
use FilesystemIterator;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

/**
 * The document Scramble generates from the app's routes. Generating takes
 * seconds, so it is kept until a watched file (`docs.reference.watch`)
 * changes: an edit, or a deploy, shows up on the next request with no
 * command to run.
 *
 * @internal
 */
final class ScrambleSource
{
    /** How long a failure is remembered, so it isn't repeated per request. */
    private const FAILURE_SECONDS = 60;

    /**
     * How long a document is kept while a watched file is this recent. PHP can
     * still be running the code from before the edit (opcache, a deploy that
     * hasn't reloaded it yet): what it writes then must not stay for good.
     */
    private const SETTLE_SECONDS = 60;

    private ?string $fingerprint = null;

    /** When the newest watched file changed. */
    private int $changedAt = 0;

    /** @var array<string, string> each document read, hashed */
    private array $hashes = [];

    public function __construct(private readonly UrlGenerator $url, private readonly Router $router) {}

    public static function installed(): bool
    {
        return class_exists(Scramble::class);
    }

    /**
     * @throws RuntimeException when Scramble isn't installed or can't generate it
     */
    public function document(string $api, ?Repository $cache): OpenApiDocument
    {
        $path = "scramble:{$api}";

        if (! self::installed()) {
            throw new RuntimeException('Scramble is not installed (composer require dedoc/scramble).');
        }

        if ($cache === null) {
            return OpenApiDocument::fromArray($this->generate($api), $path);
        }

        $key  = "kinetix.docs.scramble:{$api}";
        $held = $this->cached($cache, $key) ?? $this->locked($cache, $key, function () use ($cache, $key, $api): array {
            // Another request may have written it while this one waited.
            return $this->cached($cache, $key) ?? $this->store($cache, $key, $api);
        });

        if (isset($held['error'])) {
            throw new RuntimeException($held['error']);
        }

        $this->hashes[$api] = (string) ($held['hash'] ?? '');

        return OpenApiDocument::fromArray($held['spec'] ?? null, $path);
    }

    /**
     * Which document was read: changes with what it says, not with the files.
     */
    public function hash(string $api): string
    {
        return $this->hashes[$api] ?? '';
    }

    /**
     * Every watched file's path, size and modification time, hashed, with the
     * settings the document is written from and the routes this process runs:
     * one still on the old routes doesn't pass its document for the new one.
     */
    public function fingerprint(): string
    {
        if ($this->fingerprint !== null) {
            return $this->fingerprint;
        }

        $parts = [(string) config('app.url'), (string) config('app.name'), md5((string) json_encode(config('scramble')))];

        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            $parts[] = implode('|', $route->methods())." {$route->uri()} {$route->getActionName()} ".json_encode($route->getAction('middleware'));
        }

        foreach ((array) config('kinetix.docs.reference.watch', ['app', 'routes', 'database/migrations', 'composer.lock']) as $watched) {
            $path = base_path((string) $watched);

            if (is_file($path)) {
                $this->changedAt = max($this->changedAt, (int) filemtime($path));
                $parts[]         = "{$watched}:".filesize($path).':'.filemtime($path);
            } elseif (is_dir($path)) {
                foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS), flags: RecursiveIteratorIterator::CATCH_GET_CHILD) as $file) {
                    // A broken link has no size to read.
                    if (! $file->isFile()) {
                        continue;
                    }

                    $this->changedAt = max($this->changedAt, $file->getMTime());
                    $parts[]         = substr($file->getPathname(), strlen(base_path())).':'.$file->getSize().':'.$file->getMTime();
                }
            }
        }

        sort($parts);

        return $this->fingerprint = md5(implode('|', $parts));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function cached(Repository $cache, string $key): ?array
    {
        $held = $cache->get($key);

        return is_array($held) && ($held['fingerprint'] ?? null) === $this->fingerprint() ? $held : null;
    }

    /**
     * @return array{fingerprint: string, hash?: string, spec?: array<string, mixed>, error?: string}
     */
    private function store(Repository $cache, string $key, string $api): array
    {
        try {
            $spec = $this->generate($api);
            $held = ['fingerprint' => $this->fingerprint(), 'hash' => md5((string) json_encode($spec)), 'spec' => $spec];

            now()->getTimestamp() - $this->changedAt < self::SETTLE_SECONDS
                ? $cache->put($key, $held, self::SETTLE_SECONDS)
                : $cache->forever($key, $held);
        } catch (RuntimeException $exception) {
            $held = ['fingerprint' => $this->fingerprint(), 'error' => $exception->getMessage()];
            $cache->put($key, $held, self::FAILURE_SECONDS);
        }

        return $held;
    }

    /**
     * Visitors who arrive together wait for one generation.
     *
     * @param  Closure(): array<string, mixed> $callback
     * @return array<string, mixed>
     */
    private function locked(Repository $cache, string $key, Closure $callback): array
    {
        $store = $cache->getStore();

        if (! $store instanceof LockProvider) {
            return $callback();
        }

        try {
            return $store->lock("{$key}:lock", 120)->block(30, $callback);
        } catch (LockTimeoutException) {
            throw new RuntimeException('The API document is still being generated. Try again in a moment.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function generate(string $api): array
    {
        // Scramble writes the server URLs with url(), from the request's
        // Host header. The document is kept for everybody, so it is written
        // for `app.url`, never for what one visitor sent.
        $request = $this->url->getRequest();
        $this->url->setRequest(Request::create((string) config('app.url', 'http://localhost')));

        try {
            $spec = app(Generator::class)(Scramble::getGeneratorConfig($api));

            // Plain arrays all the way down, as read from a file.
            return (array) json_decode(json_encode($spec, JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            report($exception);

            throw new RuntimeException("Scramble couldn't write the document of the [{$api}] API: {$exception->getMessage()}", 0, $exception);
        } finally {
            $this->url->setRequest($request);
        }
    }
}
