<?php

namespace App\Services\Widget;

use App\Models\Workspace;
use Illuminate\Http\Request;

/**
 * Decides whether a widget request comes from a website the workspace allows.
 *
 * The app's own host is always allowed so the in-app preview works. An entry
 * like "example.com" also covers "www.example.com"; "*.example.com" covers the
 * domain and every subdomain. Browsers send the Origin header with every
 * cross-origin fetch and EventSource request; Referer is the fallback.
 */
class OriginPolicy
{
    public function requestHost(Request $request): ?string
    {
        $source = $request->headers->get('Origin') ?: $request->headers->get('Referer');

        if (! $source || $source === 'null') {
            return null;
        }

        $host = parse_url($source, PHP_URL_HOST);

        return is_string($host) ? strtolower($host) : null;
    }

    public function allows(Workspace $workspace, ?string $host): bool
    {
        if ($host === null) {
            return false;
        }

        if ($host === $this->appHost()) {
            return true;
        }

        foreach ($workspace->allowed_domains as $allowed) {
            if ($this->matches($host, strtolower($allowed))) {
                return true;
            }
        }

        return false;
    }

    private function matches(string $host, string $allowed): bool
    {
        if (str_starts_with($allowed, '*.')) {
            $base = substr($allowed, 2);

            return $host === $base || str_ends_with($host, '.'.$base);
        }

        return $host === $allowed || $host === 'www.'.$allowed || 'www.'.$host === $allowed;
    }

    private function appHost(): ?string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($host) ? strtolower($host) : null;
    }
}
