<?php

namespace App\Http\Controllers;

use App\Actions\Branding\ResetBrandPreview;
use App\Actions\Branding\UpdateBrandSettings;
use App\Http\Requests\UpdateBrandSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BrandingController extends Controller
{
    public function edit(Request $request): Response
    {
        Gate::authorize('manage-branding');

        return Inertia::render('settings/branding', [
            'savesForEveryone' => $request->user()->is_admin,
        ]);
    }

    public function update(UpdateBrandSettingsRequest $request, UpdateBrandSettings $updateBrandSettings): RedirectResponse
    {
        Gate::authorize('manage-branding');

        $savedForEveryone = $updateBrandSettings->handle(
            $request->user(),
            $request->brandSettings(),
            $request->file('logo'),
            $request->boolean('remove_logo'),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $savedForEveryone
                ? 'Brand settings saved.'
                : 'Preview applied. Only you can see this branding.',
        ]);

        return back();
    }

    public function destroy(ResetBrandPreview $resetBrandPreview): RedirectResponse
    {
        $resetBrandPreview->handle();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Branding preview cleared.']);

        return back();
    }
}
