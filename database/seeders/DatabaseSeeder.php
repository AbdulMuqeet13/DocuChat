<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->firstOrNew(['email' => config('demo.admin.email')]);

        $admin->forceFill([
            'name' => config('demo.admin.name'),
            'password' => config('demo.admin.password'),
            'email_verified_at' => now(),
            'is_admin' => true,
        ])->save();
    }
}
