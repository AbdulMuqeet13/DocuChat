<?php

namespace App\Jobs;

use App\Actions\Insights\LabelQuestionTopics;
use App\Models\Workspace;
use App\Services\AI\AiUsageContext;
use App\Services\AI\Exceptions\AiException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class LabelTopics implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public Workspace $workspace)
    {
        $this->onQueue('low');
    }

    public function uniqueId(): string
    {
        return (string) $this->workspace->id;
    }

    public function handle(LabelQuestionTopics $labelQuestionTopics): void
    {
        AiUsageContext::set($this->workspace->id, $this->workspace->owner_id);

        try {
            $labelQuestionTopics->handle($this->workspace);
        } catch (AiException $exception) {
            // Labels are a nice-to-have; the next scheduled run will try again.
            Log::warning("Topic labeling skipped for workspace {$this->workspace->id}: {$exception->getMessage()}");
        }
    }
}
