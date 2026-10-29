<?php

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

describe('index', function () {
    it('lists only the user\'s own workspaces', function () {
        $user = User::factory()->create();
        $own = Workspace::factory()->for($user, 'owner')->create();
        Workspace::factory()->create();

        $this->actingAs($user)
            ->get(route('workspaces.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('workspaces/index')
                ->has('workspaces', 1)
                ->where('workspaces.0.id', $own->id));
    });
});

describe('store', function () {
    it('creates a workspace with assistant defaults and makes it current', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('workspaces.store'), [
            'name' => 'Northwind Legal',
            'brand_color' => '#1E3A8A',
        ]);

        $workspace = $user->workspaces()->sole();
        $response->assertRedirect(route('workspaces.show', $workspace));

        expect($workspace)
            ->name->toBe('Northwind Legal')
            ->brand_color->toBe('#1e3a8a')
            ->assistant_name->toBe('Northwind Legal Assistant')
            ->public_key->toStartWith('ws_')
            ->allowed_domains->toBe([]);
        expect($user->fresh()->current_workspace_id)->toBe($workspace->id);
    });

    it('rejects a color that is not a six digit hex value', function (string $color) {
        $this->actingAs(User::factory()->create())
            ->post(route('workspaces.store'), ['name' => 'Bluepeak Clinic', 'brand_color' => $color])
            ->assertSessionHasErrors(['brand_color' => 'The brand color must be a hex color like #4f46e5.']);
    })->with([
        'named color' => 'blue',
        'three digits' => '#fff',
        'missing hash' => '4f46e5',
    ]);

    it('requires a name', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('workspaces.store'), ['brand_color' => '#4f46e5'])
            ->assertSessionHasErrors(['name' => 'The name field is required.']);
    });

    it('forbids creating more workspaces than the demo allows', function () {
        config(['demo.enabled' => true, 'demo.limits.workspaces_per_user' => 1]);
        $user = User::factory()->create();
        Workspace::factory()->for($user, 'owner')->create();

        $this->actingAs($user)
            ->post(route('workspaces.store'), ['name' => 'One Too Many', 'brand_color' => '#4f46e5'])
            ->assertForbidden();

        expect($user->workspaces()->count())->toBe(1);
    });

    it('does not limit workspaces outside demo mode', function () {
        config(['demo.enabled' => false, 'demo.limits.workspaces_per_user' => 1]);
        $user = User::factory()->create();
        Workspace::factory()->for($user, 'owner')->create();

        $this->actingAs($user)
            ->post(route('workspaces.store'), ['name' => 'Second Client', 'brand_color' => '#4f46e5'])
            ->assertRedirect();

        expect($user->workspaces()->count())->toBe(2);
    });
});

describe('show', function () {
    it('renders the workspace and remembers it as current', function () {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->for($user, 'owner')->create();

        $this->actingAs($user)
            ->get(route('workspaces.show', $workspace))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('workspaces/show')
                ->where('workspace.id', $workspace->id)
                ->where('currentWorkspaceId', $workspace->id));

        expect($user->fresh()->current_workspace_id)->toBe($workspace->id);
    });

    it('returns 404 for another user\'s workspace', function () {
        $workspace = Workspace::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('workspaces.show', $workspace))
            ->assertNotFound();
    });
});

describe('update', function () {
    it('updates settings and stores an uploaded logo', function () {
        Storage::fake('public');
        $user = User::factory()->create();
        $workspace = Workspace::factory()->for($user, 'owner')->create();

        $this->actingAs($user)->put(route('workspaces.update', $workspace), [
            'name' => 'Bluepeak Clinic',
            'brand_color' => '#0D9488',
            'assistant_name' => 'Bluepeak Helper',
            'welcome_message' => 'Hello! Ask me about appointments.',
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])->assertRedirect();

        $workspace->refresh();
        expect($workspace)
            ->name->toBe('Bluepeak Clinic')
            ->brand_color->toBe('#0d9488')
            ->assistant_name->toBe('Bluepeak Helper')
            ->logo_path->not->toBeNull();
        Storage::disk('public')->assertExists($workspace->logo_path);
    });

    it('removes the logo file when asked', function () {
        Storage::fake('public');
        $user = User::factory()->create();
        $path = UploadedFile::fake()->image('old.png')->store('workspaces', 'public');
        $workspace = Workspace::factory()->for($user, 'owner')->create(['logo_path' => $path]);

        $this->actingAs($user)->put(route('workspaces.update', $workspace), [
            ...$workspace->only(['name', 'brand_color', 'assistant_name', 'welcome_message']),
            'remove_logo' => true,
        ])->assertRedirect();

        expect($workspace->fresh()->logo_path)->toBeNull();
        Storage::disk('public')->assertMissing($path);
    });

    it('rejects SVG logos', function () {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->for($user, 'owner')->create();

        $this->actingAs($user)->put(route('workspaces.update', $workspace), [
            ...$workspace->only(['name', 'brand_color', 'assistant_name', 'welcome_message']),
            'logo' => UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml'),
        ])->assertSessionHasErrors('logo');
    });

    it('returns 404 for another user\'s workspace', function () {
        $workspace = Workspace::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('workspaces.update', $workspace), [
                'name' => 'Hijacked',
                'brand_color' => '#000000',
                'assistant_name' => 'Hijacked',
                'welcome_message' => 'Hijacked',
            ])
            ->assertNotFound();

        expect($workspace->fresh()->name)->not->toBe('Hijacked');
    });
});

describe('destroy', function () {
    it('deletes the workspace and its logo', function () {
        Storage::fake('public');
        $user = User::factory()->create();
        $path = UploadedFile::fake()->image('logo.png')->store('workspaces', 'public');
        $workspace = Workspace::factory()->for($user, 'owner')->create(['logo_path' => $path]);

        $this->actingAs($user)
            ->delete(route('workspaces.destroy', $workspace))
            ->assertRedirect(route('workspaces.index'));

        $this->assertModelMissing($workspace);
        Storage::disk('public')->assertMissing($path);
    });

    it('returns 404 for another user\'s workspace', function () {
        $workspace = Workspace::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('workspaces.destroy', $workspace))
            ->assertNotFound();

        $this->assertModelExists($workspace);
    });
});
