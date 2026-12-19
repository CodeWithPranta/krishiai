<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CompressJsonResponse
{
    /**
     * Gzip JSON API responses when the client accepts it and compression pays off.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldCompress($request, $response)) {
            return $response;
        }

        $content = $response->getContent();

        if (! is_string($content) || strlen($content) < 1024) {
            return $response;
        }

        $compressed = gzencode($content, 6);

        if ($compressed === false) {
            return $response;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($compressed));
        $response->headers->set(
            'Vary',
            trim($response->headers->get('Vary', '').', Accept-Encoding', ', '),
        );

        return $response;
    }

    private function shouldCompress(Request $request, Response $response): bool
    {
        if (! $request->is('api/*') || $request->isMethod('HEAD')) {
            return false;
        }

        if (! str_contains((string) $request->headers->get('Accept-Encoding', ''), 'gzip')) {
            return false;
        }

        if ($response->headers->has('Content-Encoding')) {
            return false;
        }

        if (in_array($response->getStatusCode(), [204, 304], true)) {
            return false;
        }

        $type = strtolower((string) $response->headers->get('Content-Type', ''));

        return str_contains($type, 'json') || str_starts_with($type, 'text/');
    }
}
