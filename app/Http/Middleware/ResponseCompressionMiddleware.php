<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResponseCompressionMiddleware
{
    private const MIN_BYTES = 1024;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            ! function_exists('gzencode')
            || $response instanceof BinaryFileResponse
            || $response instanceof StreamedResponse
            || $response->headers->has('Content-Encoding')
            || ! $this->clientAcceptsGzip($request)
            || ! $this->isCompressibleType((string) $response->headers->get('Content-Type', ''))
        ) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || strlen($content) < self::MIN_BYTES) {
            return $response;
        }

        // Level 4 memberi rasio kompresi ~75-85% dengan beban CPU minimal pada server Windows sekolah
        $compressed = gzencode($content, 4);
        if ($compressed === false || strlen($compressed) >= strlen($content)) {
            return $response;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($compressed));

        $vary = (string) $response->headers->get('Vary', '');
        if (! str_contains(strtolower($vary), 'accept-encoding')) {
            $response->headers->set('Vary', $vary !== '' ? $vary.', Accept-Encoding' : 'Accept-Encoding');
        }

        return $response;
    }

    protected function clientAcceptsGzip(Request $request): bool
    {
        return str_contains(strtolower((string) $request->header('Accept-Encoding', '')), 'gzip');
    }

    protected function isCompressibleType(string $contentType): bool
    {
        $lower = strtolower($contentType);

        return str_starts_with($lower, 'text/html')
            || str_starts_with($lower, 'application/json')
            || str_starts_with($lower, 'application/xml')
            || str_starts_with($lower, 'text/xml')
            || str_starts_with($lower, 'text/plain');
    }
}
