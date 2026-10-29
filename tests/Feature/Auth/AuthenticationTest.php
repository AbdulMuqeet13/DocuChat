<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the login screen', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/login'));
});

it('logs a user in and sends them to the dashboard', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('rejects an invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);

    $this->assertGuest();
});

it('registers a new user', function () {
    $this->post(route('register.store'), [
        'name' => 'Ada Example',
        'email' => 'ada@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
    expect(User::where('email', 'ada@example.test')->first())
        ->is_admin->toBeFalse()
        ->is_sandbox->toBeFalse();
});

it('redirects guests away from the app to the login screen', function () {
    $this->get(route('workspaces.index'))->assertRedirect(route('login'));
});

it('logs a user out', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
});
