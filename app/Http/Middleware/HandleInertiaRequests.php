<?php

namespace App\Http\Middleware;

use App\Services\AI\SpendGuard;
use App\Services\Branding\BrandingService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'brand' => fn (): array => app(BrandingService::class)->current()->toArray(),
            'auth' => [
                'user' => $user?->only(['id', 'name', 'email', 'is_admin', 'is_sandbox']),
                'can' => [
                    'manageBranding' => $user?->can('manage-branding') ?? false,
                    'viewAiUsage' => $user?->can('view-ai-usage') ?? false,
                ],
            ],
            'workspaces' => fn (): array => $user
                ? $user->workspaces()->orderBy('name')->get(['id', 'name', 'brand_color', 'logo_path'])->all()
                : [],
            'currentWorkspaceId' => fn (): ?int => $user?->current_workspace_id,
            'demo' => fn (): array => [
                'enabled' => (bool) config('demo.enabled'),
                'resetTime' => config('demo.enabled') ? (string) config('demo.reset_time') : null,
                'aiPaused' => app(SpendGuard::class)->isExhausted(),
                'isSandbox' => (bool) $user?->is_sandbox,
            ],
            'status' => fn (): ?string => $request->session()->get('status'),
        ];
    }
}
