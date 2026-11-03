<?php

namespace App\Http\Controllers;

use App\Actions\Demo\StartDemoSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DemoSessionController extends Controller
{
    /**
     * One click: a fresh sandbox account with its own copy of the sample workspaces.
     */
    public function store(Request $request, StartDemoSession $startDemoSession): RedirectResponse
    {
        abort_unless(config('demo.enabled'), 404);

        $user = $startDemoSession->handle();

        Auth::login($user);
        $request->session()->regenerate();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Welcome! This is your private copy of the demo. It resets nightly.']);

        return to_route('dashboard');
    }
}
