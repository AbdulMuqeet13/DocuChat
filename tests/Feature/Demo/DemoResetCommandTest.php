<?php

use App\Actions\Demo\SeedSampleWorkspaces;
use App\Models\Document;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AI\AiManager;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    app(AiManager::class)->fake();
    config([
        'demo.enabled' => true,
        'ai.embedding_model' => 'fake-embedding-model',
        'demo.embedding_fixture' => sys_get_temp_dir().'/docuchat-test-fixture-'.uniqid().'.json',
    ]);
});

it('removes visitors and rebuilds the samples while keeping administrators', function () {
    $admin = User::factory()->admin()->create();
    $adminOwn = Workspace::factory()->for($admin, 'owner')->create(['name' => 'Agency Workspace']);
    $oldTemplates = app(SeedSampleWorkspaces::class)->handle($admin);
    $visitor = User::factory()->sandbox()->create();
    $visitorWorkspace = Workspace::factory()->for($visitor, 'owner')->create();
    Storage::disk('local')->put("documents/{$visitorWorkspace->id}/upload.txt", 'visitor file');
    Document::factory()->for($visitorWorkspace)->create(['storage_path' => "documents/{$visitorWorkspace->id}/upload.txt"]);
    Storage::disk('public')->put('branding/previews/logo.png', 'png');

    $this->artisan('demo:reset', ['--force' => true])
        ->expectsOutputToContain('removed 1 visitor account(s)')
        ->assertSuccessful();

    $this->assertModelMissing($visitor);
    $this->assertModelMissing($visitorWorkspace);
    Storage::disk('local')->assertMissing("documents/{$visitorWorkspace->id}/upload.txt");
    Storage::disk('public')->assertMissing('branding/previews/logo.png');

    $this->assertModelExists($admin);
    $this->assertModelExists($adminOwn);
    foreach ($oldTemplates as $template) {
        $this->assertModelMissing($template);
    }
    expect($admin->workspaces()->where('is_sample', true)->pluck('name')->all())->toBe(['Northwind Legal', 'Bluepeak Clinic']);
});

it('refuses to run outside demo mode without --force', function () {
    config(['demo.enabled' => false]);
    $visitor = User::factory()->create();

    $this->artisan('demo:reset')->assertFailed();

    $this->assertModelExists($visitor);
});

it('is scheduled nightly', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('demo:reset');
});
