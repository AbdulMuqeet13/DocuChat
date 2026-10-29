<?php

use App\Models\User;
use App\Models\Workspace;

it('sends a user without workspaces to onboarding', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('workspaces.create'));
});

it('sends the user to the workspace they last opened', function () {
    $user = User::factory()->create();
    $lastOpened = Workspace::factory()->for($user, 'owner')->create();
    Workspace::factory()->for($user, 'owner')->create();
    $user->forceFill(['current_workspace_id' => $lastOpened->id])->save();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('workspaces.show', $lastOpened));
});

it('falls back to the newest workspace when none was opened yet', function () {
    $user = User::factory()->create();
    Workspace::factory()->for($user, 'owner')->create();
    $newest = Workspace::factory()->for($user, 'owner')->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('workspaces.show', $newest));
});
