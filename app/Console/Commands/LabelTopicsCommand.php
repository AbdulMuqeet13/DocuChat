<?php

namespace App\Console\Commands;

use App\Enums\MessageRole;
use App\Jobs\LabelTopics;
use App\Models\Workspace;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('insights:label-topics')]
#[Description('Queue topic labeling for workspaces that have unlabeled questions')]
class LabelTopicsCommand extends Command
{
    public function handle(): int
    {
        $workspaces = Workspace::query()
            ->whereHas('messages', fn ($query) => $query->where('role', MessageRole::User)->whereNull('topic'))
            ->get();

        $workspaces->each(fn (Workspace $workspace) => LabelTopics::dispatch($workspace));

        $this->components->info("Queued topic labeling for {$workspaces->count()} workspace(s).");

        return self::SUCCESS;
    }
}
