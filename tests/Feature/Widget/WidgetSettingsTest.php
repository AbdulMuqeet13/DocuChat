<?php

use App\Models\User;
use App\Models\Workspace;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the embed code with the workspace public key', function () {
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->get(route('workspaces.widget.edit', $workspace))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('widget/edit')
            ->where('embedCode', '<script src="'.route('widget.script').'" data-key="'.$workspace->public_key.'" async></script>'));
});

it('normalizes pasted URLs into allowed domains', function () {
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->put(route('workspaces.widget.update', $workspace), [
            'domains' => "https://www.Northwind-Legal.test/contact\n*.bluepeak.test, northwind-legal.test\n\n",
        ])
        ->assertRedirect();

    expect($workspace->fresh()->allowed_domains)->toBe(['www.northwind-legal.test', '*.bluepeak.test', 'northwind-legal.test']);
});

it('rejects invalid domains', function () {
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->put(route('workspaces.widget.update', $workspace), ['domains' => 'not a domain'])
        ->assertSessionHasErrors('domains');

    expect($workspace->fresh()->allowed_domains)->toBe([]);
});

it('clears all domains when the list is empty', function () {
    $workspace = Workspace::factory()->create(['allowed_domains' => ['example.test']]);

    $this->actingAs($workspace->owner)->put(route('workspaces.widget.update', $workspace), ['domains' => '']);

    expect($workspace->fresh()->allowed_domains)->toBe([]);
});

it('returns 404 for another user\'s workspace', function () {
    $workspace = Workspace::factory()->create();

    $this->actingAs(User::factory()->create())
        ->put(route('workspaces.widget.update', $workspace), ['domains' => 'evil.test'])
        ->assertNotFound();
});

it('renders the sample website with the real embed tag', function () {
    $workspace = Workspace::factory()->create(['name' => 'Bluepeak Clinic']);

    $this->actingAs($workspace->owner)
        ->get(route('workspaces.widget.preview', $workspace))
        ->assertOk()
        ->assertSee('Bluepeak Clinic')
        ->assertSee('data-key="'.$workspace->public_key.'"', escape: false);
});

it('serves the widget script with a JavaScript content type', function () {
    $this->get(route('widget.script'))
        ->assertHeader('Content-Type', 'application/javascript; charset=utf-8')
        ->assertHeader('Access-Control-Allow-Origin', '*');
});
