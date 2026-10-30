<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\Branding\ColorContrast;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * A fictional company homepage with the real widget embedded, for demos.
 */
class WidgetPreviewController extends Controller
{
    public function __invoke(Workspace $workspace): View
    {
        Gate::authorize('view', $workspace);

        return view('widget-preview', [
            'workspace' => $workspace,
            'foreground' => ColorContrast::foregroundFor($workspace->brand_color),
            'starterQuestions' => $workspace->starterQuestions()->pluck('question'),
        ]);
    }
}
