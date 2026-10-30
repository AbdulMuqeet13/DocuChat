<?php

namespace App\Actions\Chat;

use App\Models\StarterQuestion;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class SyncStarterQuestions
{
    /**
     * Replace the workspace's suggested questions with the given list, in order.
     *
     * @param  list<string>  $questions
     */
    public function handle(Workspace $workspace, array $questions): void
    {
        $questions = array_values(array_filter(array_map('trim', $questions), fn (string $question): bool => $question !== ''));

        DB::transaction(function () use ($workspace, $questions): void {
            StarterQuestion::query()->where('workspace_id', $workspace->id)->delete();

            foreach ($questions as $position => $question) {
                $workspace->starterQuestions()->create(['question' => $question, 'position' => $position]);
            }
        });
    }
}
