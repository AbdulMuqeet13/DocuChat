<?php

use App\Models\User;
use App\Models\Workspace;

it('lets only the owner view, update and delete a workspace', function (string $ability) {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->for($owner, 'owner')->create();

    expect($owner->can($ability, $workspace))->toBeTrue()
        ->and(User::factory()->create()->can($ability, $workspace))->toBeFalse();
})->with(['view', 'update', 'delete']);

it('allows creating workspaces up to the demo limit', function () {
    config(['demo.enabled' => true, 'demo.limits.workspaces_per_user' => 2]);
    $user = User::factory()->create();
    Workspace::factory()->for($user, 'owner')->create();

    expect($user->can('create', Workspace::class))->toBeTrue();

    Workspace::factory()->for($user, 'owner')->create();

    expect($user->can('create', Workspace::class))->toBeFalse();
});
