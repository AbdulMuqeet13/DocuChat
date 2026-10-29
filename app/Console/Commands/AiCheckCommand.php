<?php

namespace App\Console\Commands;

use App\Enums\AiFeature;
use App\Services\AI\AiManager;
use App\Services\AI\Data\ChatMessage;
use App\Services\AI\Data\ChatRequest;
use App\Services\AI\Exceptions\AiException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ai:check {--skip-embeddings : Only check the chat provider}')]
#[Description('Send one tiny chat and embedding request to verify AI provider credentials and models')]
class AiCheckCommand extends Command
{
    public function handle(AiManager $ai): int
    {
        $healthy = $this->check('Chat', function () use ($ai): string {
            $client = $ai->chat();
            $response = $client->chat(new ChatRequest(
                AiFeature::Chat,
                'You are a connectivity check. Reply with the single word: OK',
                [ChatMessage::user('Ping')],
                maxOutputTokens: 1024,
            ));

            return "{$client->provider()} / {$response->model} replied \"".trim($response->text).'"';
        });

        if (! $this->option('skip-embeddings')) {
            $healthy = $this->check('Embeddings', function () use ($ai): string {
                $client = $ai->embeddings();
                $response = $client->embed(['DocuChat connectivity check']);

                return "{$client->provider()} / {$response->model} returned ".count($response->vectors[0]).' dimensions';
            }) && $healthy;
        }

        return $healthy ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  callable(): string  $probe
     */
    private function check(string $label, callable $probe): bool
    {
        try {
            $this->components->twoColumnDetail($label, '<fg=green>'.$probe().'</>');

            return true;
        } catch (AiException $exception) {
            $this->components->twoColumnDetail($label, '<fg=red>'.$exception->getMessage().'</>');

            return false;
        }
    }
}
