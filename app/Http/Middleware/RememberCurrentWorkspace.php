<?php

namespace App\Http\Middleware;

use App\Actions\Workspaces\SwitchWorkspace;
use App\Models\Workspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the sidebar's workspace switcher in sync with the workspace in the URL.
 */
class RememberCurrentWorkspace
{
    public function __construct(private SwitchWorkspace $switchWorkspace) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $workspace = $request->route('workspace');
        $user = $request->user();

        if ($workspace instanceof Workspace && $user?->ownsWorkspace($workspace)) {
            $this->switchWorkspace->handle($user, $workspace);
        }

        return $next($request);
    }
}
