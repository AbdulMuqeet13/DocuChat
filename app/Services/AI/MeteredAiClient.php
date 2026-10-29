<?php

namespace App\Services\AI;

use App\Enums\AiCallStatus;
use App\Enums\AiFeature;
use App\Models\AiUsageLog;
use App\Services\AI\Data\ChatRequest;
use App\Services\AI\Data\ChatResponse;
use App\Services\AI\Data\EmbeddingResponse;
use App\Services\AI\Data\JsonSchema;
use App\Services\AI\Data\StructuredResponse;
use App\Services\AI\Data\TokenUsage;
use App\Services\AI\Exceptions\AiException;
use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Decorates a provider driver: enforces the spend cap, then logs every call
 * (tokens, estimated cost, duration, status) to ai_usage_logs.
 */
class MeteredAiClient implements AiClient
{
    public function __construct(
        private AiClient $driver,
        private CostEstimator $costs,
        private SpendGuard $spendGuard,
    ) {}

    public function provider(): string
    {
        return $this->driver->provider();
    }

    public function model(): string
    {
        return $this->driver->model();
    }

    public function chat(ChatRequest $request): ChatResponse
    {
        return $this->metered(
            $request->feature,
            fn (): ChatResponse => $this->driver->chat($request),
            fn (ChatResponse $response): array => [$response->usage, $response->model],
        );
    }

    public function streamChat(ChatRequest $request, Closure $onDelta): ChatResponse
    {
        return $this->metered(
            $request->feature,
            fn (): ChatResponse => $this->driver->streamChat($request, $onDelta),
            fn (ChatResponse $response): array => [$response->usage, $response->model],
        );
    }

    public function structured(ChatRequest $request, JsonSchema $schema): StructuredResponse
    {
        return $this->metered(
            $request->feature,
            fn (): StructuredResponse => $this->driver->structured($request, $schema),
            fn (StructuredResponse $response): array => [$response->usage, $response->model],
        );
    }

    public function embed(array $inputs): EmbeddingResponse
    {
        return $this->metered(
            AiFeature::Embedding,
            fn (): EmbeddingResponse => $this->driver->embed($inputs),
            fn (EmbeddingResponse $response): array => [$response->usage, $response->model],
        );
    }

    /**
     * @template TResponse
     *
     * @param  Closure(): TResponse  $call
     * @param  Closure(TResponse): array{TokenUsage, string}  $usageOf
     * @return TResponse
     *
     * @throws AiException
     */
    private function metered(AiFeature $feature, Closure $call, Closure $usageOf): mixed
    {
        $this->spendGuard->ensureWithinBudget();

        $startedAt = hrtime(true);

        try {
            $response = $call();
        } catch (AiException $exception) {
            $this->record($feature, $this->safeModel(), new TokenUsage, $startedAt, $exception->status(), $exception->getMessage());

            throw $exception;
        } catch (Throwable $exception) {
            $this->record($feature, $this->safeModel(), new TokenUsage, $startedAt, AiCallStatus::Failed, $exception->getMessage());

            throw new AiException('Unexpected AI client failure: '.$exception->getMessage(), $exception);
        }

        [$usage, $model] = $usageOf($response);
        $this->record($feature, $model, $usage, $startedAt, AiCallStatus::Success);

        return $response;
    }

    private function record(AiFeature $feature, string $model, TokenUsage $usage, int $startedAt, AiCallStatus $status, ?string $error = null): void
    {
        try {
            AiUsageLog::create([
                'user_id' => AiUsageContext::userId() ?? auth()->id(),
                'workspace_id' => AiUsageContext::workspaceId(),
                'ip_address' => AiUsageContext::ipAddress() ?? (app()->runningInConsole() ? null : request()->ip()),
                'feature' => $feature,
                'provider' => $this->driver->provider(),
                'model' => $model,
                'input_tokens' => $usage->inputTokens,
                'output_tokens' => $usage->outputTokens,
                'estimated_cost_usd' => $this->costs->estimate($model, $usage),
                'duration_ms' => (int) ((hrtime(true) - $startedAt) / 1_000_000),
                'status' => $status,
                'error_message' => $error === null ? null : Str::limit($error, 490),
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            // Never let bookkeeping break the user-facing feature.
            Log::error('Failed to record AI usage: '.$exception->getMessage());
        }
    }

    private function safeModel(): string
    {
        try {
            return $this->driver->model();
        } catch (AiException) {
            return 'unconfigured';
        }
    }
}
