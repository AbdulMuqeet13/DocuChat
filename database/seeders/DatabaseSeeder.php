<?php

namespace Database\Seeders;

use App\Actions\Demo\ProvisionSampleWorkspaces;
use App\Actions\Demo\SeedSampleWorkspaces;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the administrator and the fictional sample workspaces.
     */
    public function run(SeedSampleWorkspaces $seedSampleWorkspaces): void
    {
        $admin = User::query()->firstOrNew(['email' => config('demo.admin.email')]);

        $admin->forceFill([
            'name' => config('demo.admin.name'),
            'password' => config('demo.admin.password'),
            'email_verified_at' => now(),
            'is_admin' => true,
        ])->save();

        if (ProvisionSampleWorkspaces::templates() === []) {
            $seedSampleWorkspaces->handle($admin);
        }
    }
}
