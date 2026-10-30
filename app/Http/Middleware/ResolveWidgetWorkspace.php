<?php

namespace App\Http\Middleware;

use App\Models\Workspace;
use App\Services\Widget\OriginPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Loads the workspace for a widget public key and rejects websites that are
 * not on the workspace's allowed-domains list.
 */
class ResolveWidgetWorkspace
{
    public function __construct(private OriginPolicy $origins) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $workspace = Workspace::query()->where('public_key', (string) $request->route('publicKey'))->first();

        if ($workspace === null) {
            return response()->json(['message' => 'This chat widget is not available.'], 404);
        }

        $host = $this->origins->requestHost($request);

        if (! $this->origins->allows($workspace, $host)) {
            return response()->json([
                'message' => $host === null
                    ? 'Widget requests must come from a website.'
                    : "This chat widget is not enabled for {$host}.",
            ], 403);
        }

        $request->attributes->set('widgetWorkspace', $workspace);
        $request->attributes->set('widgetOrigin', $host);

        return $next($request);
    }
}
