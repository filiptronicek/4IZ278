<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConfigurePasskeyOrigins
{
    public function handle(Request $request, Closure $next): Response
    {
        $originHeader = $this->normalizeOrigin($request->headers->get('Origin'));
        $requestOrigin = $this->normalizeOrigin($request->getSchemeAndHttpHost());
        $appOrigin = $this->normalizeOrigin(config('app.url'));

        $effectiveOrigin = $originHeader ?? $requestOrigin ?? $appOrigin;

        if ($effectiveOrigin !== null) {
            $allowedOrigins = array_values(array_unique(array_filter([
                $originHeader,
                $requestOrigin,
                $appOrigin,
            ])));

            $relyingPartyId = parse_url($effectiveOrigin, PHP_URL_HOST);

            if (is_string($relyingPartyId) && $relyingPartyId !== '') {
                config([
                    'passkeys.relying_party_id' => $relyingPartyId,
                    'passkeys.allowed_origins' => $allowedOrigins !== []
                        ? $allowedOrigins
                        : [$effectiveOrigin],
                ]);
            }
        }

        return $next($request);
    }

    private function normalizeOrigin(?string $origin): ?string
    {
        if (! is_string($origin)) {
            return null;
        }

        $origin = rtrim(trim($origin), '/');

        return $origin !== '' && $origin !== 'null' ? $origin : null;
    }
}
