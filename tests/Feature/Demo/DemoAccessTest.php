<?php

use App\Actions\Demo\SeedSampleWorkspaces;
use App\Models\AiUsageLog;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AI\AiManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    app(AiManager::class)->fake();
    config([
        'ai.embedding_model' => 'fake-embedding-model',
        'demo.embedding_fixture' => sys_get_temp_dir().'/docuchat-test-fixture-'.uniqid().'.json',
    ]);
});

function seedTemplates(): User
{
    $admin = User::factory()->admin()->create();
    app(SeedSampleWorkspaces::class)->handle($admin);

    return $admin;
}

it('starts a private sandbox with copies of the sample workspaces', function () {
    config(['demo.enabled' => true]);
    seedTemplates();

    $this->post(route('demo.store'))->assertRedirect(route('dashboard'));

    $visitor = User::where('is_sandbox', true)->sole();
    $this->assertAuthenticatedAs($visitor);
    expect($visitor->workspaces()->pluck('name')->all())->toBe(['Northwind Legal', 'Bluepeak Clinic'])
        ->and($visitor->current_workspace_id)->toBe($visitor->workspaces()->orderBy('id')->value('id'))
        ->and($visitor->email)->toEndWith('@demo.invalid');
});

it('is not available outside demo mode', function () {
    config(['demo.enabled' => false]);

    $this->post(route('demo.store'))->assertNotFound();
    expect(User::count())->toBe(0);
});

it('limits how many sandboxes one IP can start', function () {
    config(['demo.enabled' => true, 'demo.limits.demo_sessions_per_ip_per_hour' => 1]);

    $this->post(route('demo.store'))->assertRedirect();
    auth()->logout();
    $this->post(route('demo.store'))->assertTooManyRequests();
});

it('gives new accounts their own sample workspaces in demo mode', function () {
    config(['demo.enabled' => true]);
    seedTemplates();

    $this->post(route('register.store'), [
        'name' => 'Prospect',
        'email' => 'prospect@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard'));

    $user = User::where('email', 'prospect@example.test')->sole();
    expect($user->is_sandbox)->toBeTrue()
        ->and($user->workspaces()->count())->toBe(2);
});

it('does not provision samples for new accounts outside demo mode', function () {
    config(['demo.enabled' => false]);
    seedTemplates();

    $this->post(route('register.store'), [
        'name' => 'Client',
        'email' => 'client@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'client@example.test')->sole();
    expect($user->is_sandbox)->toBeFalse()
        ->and($user->workspaces()->count())->toBe(0);
});

it('shares the demo state with the UI, including when AI is paused', function () {
    config(['demo.enabled' => true, 'demo.reset_time' => '03:00', 'demo.limits.daily_spend_cap_usd' => 0.01]);
    AiUsageLog::factory()->costing(0.02)->create();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('demo.enabled', true)
        ->where('demo.resetTime', '03:00')
        ->where('demo.aiPaused', true));
});

it('caps document uploads per hour in demo mode', function () {
    Queue::fake();
    config(['demo.enabled' => true, 'demo.limits.document_uploads_per_hour' => 1]);
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->post(route('workspaces.documents.store', $workspace), ['file' => UploadedFile::fake()->createWithContent('a.txt', 'one')])
        ->assertRedirect();
    $this->actingAs($workspace->owner)
        ->post(route('workspaces.documents.store', $workspace), ['file' => UploadedFile::fake()->createWithContent('b.txt', 'two')])
        ->assertTooManyRequests();
});
