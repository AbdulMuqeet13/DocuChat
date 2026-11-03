<?php

use App\Models\Document;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['app.debug' => false]);
});

it('renders a branded page for missing pages', function () {
    $this->get('/this-page-does-not-exist')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/show')
            ->where('status', 404)
            ->has('brand.name'));
});

it('renders a branded page when access is denied', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.ai-usage'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('errors/show')->where('status', 403));
});

it('hides server error details when debug is off', function () {
    Route::get('/boom', fn () => throw new RuntimeException('secret stack detail'))->middleware('web');

    $this->get('/boom')
        ->assertServerError()
        ->assertDontSee('secret stack detail')
        ->assertInertia(fn (Assert $page) => $page->component('errors/show')->where('status', 500));
});

it('keeps JSON errors for API callers like the widget', function () {
    $this->getJson('/widget/v1/ws_unknown/config', ['Origin' => 'https://example.test'])
        ->assertNotFound()
        ->assertJsonPath('message', 'This chat widget is not available.');
});

it('shows live setup progress on the workspace overview', function () {
    $workspace = Workspace::factory()->create(['allowed_domains' => ['example.test']]);
    Document::factory()->for($workspace)->create();
    Document::factory()->for($workspace)->failed()->create();

    $this->actingAs($workspace->owner)
        ->get(route('workspaces.show', $workspace))
        ->assertInertia(fn (Assert $page) => $page
            ->where('overview.documents', 2)
            ->where('overview.readyDocuments', 1)
            ->where('overview.hasConversations', false)
            ->where('overview.allowedDomains', 1));
});
