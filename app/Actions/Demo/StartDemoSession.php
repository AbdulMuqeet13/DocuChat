<?php

namespace App\Actions\Demo;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a throwaway sandbox account with its own copy of the sample
 * workspaces. Sandbox accounts are deleted by demo:reset.
 */
class StartDemoSession
{
    public function __construct(private ProvisionSampleWorkspaces $provisionSampleWorkspaces) {}

    public function handle(): User
    {
        return DB::transaction(function (): User {
            $user = new User([
                'name' => 'Demo visitor',
                'email' => 'visitor-'.Str::lower(Str::random(12)).'@demo.invalid',
                'password' => Str::random(40),
            ]);
            $user->forceFill(['is_sandbox' => true, 'email_verified_at' => now()])->save();

            $this->provisionSampleWorkspaces->handle($user);

            return $user;
        });
    }
}
