<?php

namespace App\Actions\Demo;

use App\Actions\Workspaces\DeleteWorkspace;
use App\Models\AiUsageLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Returns the demo to a clean state: removes every visitor account and its data,
 * rebuilds the sample workspaces from database/seeders/data, and clears branding
 * previews. Administrators and their own non-sample workspaces are kept.
 */
class ResetDemo
{
    private const int USAGE_LOG_RETENTION_DAYS = 90;

    public function __construct(
        private DeleteWorkspace $deleteWorkspace,
        private SeedSampleWorkspaces $seedSampleWorkspaces,
    ) {}

    /**
     * @return array{users_removed: int, workspaces_removed: int, samples_created: int}
     */
    public function handle(): array
    {
        $visitors = User::query()->where('is_admin', false)->get();
        $workspacesRemoved = 0;

        foreach ($visitors as $visitor) {
            foreach ($visitor->workspaces as $workspace) {
                $this->deleteWorkspace->handle($workspace);
                $workspacesRemoved++;
            }

            DB::table('sessions')->where('user_id', $visitor->id)->delete();
            $visitor->delete();
        }

        foreach (ProvisionSampleWorkspaces::templates() as $template) {
            $this->deleteWorkspace->handle($template);
            $workspacesRemoved++;
        }

        Storage::disk('public')->deleteDirectory('branding/previews');
        AiUsageLog::query()->where('created_at', '<', now()->subDays(self::USAGE_LOG_RETENTION_DAYS))->delete();

        $owner = $this->sampleOwner();
        $samples = $this->seedSampleWorkspaces->handle($owner);

        return [
            'users_removed' => $visitors->count(),
            'workspaces_removed' => $workspacesRemoved,
            'samples_created' => count($samples),
        ];
    }

    private function sampleOwner(): User
    {
        $admin = User::query()->where('is_admin', true)->orderBy('id')->first();

        if ($admin !== null) {
            return $admin;
        }

        $admin = User::query()->firstOrNew(['email' => config('demo.admin.email')]);
        $admin->forceFill([
            'name' => config('demo.admin.name'),
            'password' => config('demo.admin.password'),
            'email_verified_at' => now(),
            'is_admin' => true,
        ])->save();

        return $admin;
    }
}
