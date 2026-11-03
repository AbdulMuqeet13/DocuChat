<?php

namespace App\Console\Commands;

use App\Actions\Demo\ResetDemo;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:reset {--force : Run without confirmation, and even when DEMO_MODE is off}')]
#[Description('Delete all visitor data and rebuild the sample workspaces')]
class DemoResetCommand extends Command
{
    public function handle(ResetDemo $resetDemo): int
    {
        if (! config('demo.enabled') && ! $this->option('force')) {
            $this->components->error('DEMO_MODE is off. Use --force to reset anyway.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('This deletes every non-admin account and its data. Continue?')) {
            return self::FAILURE;
        }

        $result = $resetDemo->handle();

        $this->components->info(sprintf(
            'Demo reset: removed %d visitor account(s) and %d workspace(s); created %d sample workspace(s).',
            $result['users_removed'],
            $result['workspaces_removed'],
            $result['samples_created'],
        ));

        return self::SUCCESS;
    }
}
