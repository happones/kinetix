<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A request from the docs console, answered as one from any other client.
 *
 * The console calls the API from a page of the app, without its cookies. With
 * `statefulApi()`, Sanctum tells the app's own pages by where a request comes
 * from, which a browser always says on a POST: it would ask for the session's
 * CSRF token (419) instead of reading the one sent. Not saying where it comes
 * from only takes the session away, so anyone may send the header.
 *
 * @internal
 */
final class ServeConsoleRequest
{
    public const HEADER = 'X-Kinetix-Console';

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->headers->has(self::HEADER)) {
            $request->headers->remove('Origin');
            $request->headers->remove('Referer');
        }

        return $next($request);
    }
}
