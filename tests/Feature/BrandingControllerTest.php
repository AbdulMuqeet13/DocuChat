<?php

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

$brandInput = [
    'brand_name' => 'Acme Agency',
    'primary_color' => '#DB2777',
    'support_email' => 'help@acme.test',
];

it('saves the brand for everyone when an admin updates it', function () use ($brandInput) {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('branding.update'), [...$brandInput, 'logo' => UploadedFile::fake()->image('logo.png')])
        ->assertRedirect();

    $setting = AppSetting::sole();
    expect($setting)
        ->brand_name->toBe('Acme Agency')
        ->primary_color->toBe('#db2777')
        ->support_email->toBe('help@acme.test');
    Storage::disk('public')->assertExists($setting->logo_path);

    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('brand.name', 'Acme Agency')
            ->where('brand.primaryColor', '#db2777')
            ->where('brand.foregroundColor', '#ffffff')
            ->where('brand.isPreview', false));
});

it('keeps a demo visitor\'s brand as a private session preview', function () use ($brandInput) {
    config(['demo.enabled' => true]);
    $visitor = User::factory()->create();

    $this->actingAs($visitor)
        ->post(route('branding.update'), $brandInput)
        ->assertRedirect();

    expect(AppSetting::count())->toBe(0);

    $this->actingAs($visitor)
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('brand.name', 'Acme Agency')
            ->where('brand.isPreview', true));

    $this->flushSession();

    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('brand.name', config('branding.defaults.brand_name'))
            ->where('brand.isPreview', false));
});

it('clears a branding preview and its uploaded logo', function () use ($brandInput) {
    config(['demo.enabled' => true]);
    Storage::fake('public');
    $visitor = User::factory()->create();

    $this->actingAs($visitor)->post(route('branding.update'), [
        ...$brandInput,
        'logo' => UploadedFile::fake()->image('logo.png'),
    ]);
    $previewLogo = session('branding.preview.logo_path');

    $this->actingAs($visitor)
        ->delete(route('branding.preview.destroy'))
        ->assertRedirect();

    expect(session('branding.preview'))->toBeNull();
    Storage::disk('public')->assertMissing($previewLogo);
});

it('forbids non-admins from changing branding outside demo mode', function () use ($brandInput) {
    config(['demo.enabled' => false]);

    $this->actingAs(User::factory()->create())
        ->post(route('branding.update'), $brandInput)
        ->assertForbidden();

    expect(AppSetting::count())->toBe(0);
});

it('requires a brand name and a valid color', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('branding.update'), ['primary_color' => 'pink'])
        ->assertSessionHasErrors([
            'brand_name' => 'The brand name field is required.',
            'primary_color' => 'The primary color must be a hex color like #4f46e5.',
        ]);
});

it('hides the saved logo in a demo preview when the visitor removes it', function () use ($brandInput) {
    config(['demo.enabled' => true]);
    Storage::fake('public');
    AppSetting::create([
        'brand_name' => 'Saved Brand',
        'primary_color' => '#4f46e5',
        'logo_path' => UploadedFile::fake()->image('saved.png')->store('branding', 'public'),
    ]);
    $visitor = User::factory()->create();

    $this->actingAs($visitor)->post(route('branding.update'), [...$brandInput, 'remove_logo' => true]);

    $this->actingAs($visitor)
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('brand.logoUrl', null)
            ->where('brand.isPreview', true));
});
