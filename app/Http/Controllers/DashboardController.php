<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Send the user to the workspace they last worked in, or to onboarding.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $workspace = $request->user()->resolveCurrentWorkspace();

        return $workspace
            ? to_route('workspaces.show', $workspace)
            : to_route('workspaces.create');
    }
}
