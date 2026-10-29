<?php

namespace App\Services\AI\Support;

use App\Services\AI\Exceptions\AiConfigurationException;
use App\Services\AI\Exceptions\AiException;
use App\Services\AI\Exceptions\AiRateLimitedException;
use App\Services\AI\Exceptions\AiResponseException;
use App\Services\AI\Exceptions\AiUnavailableException;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Shared HTTP plumbing for provider drivers: timeouts, retries with exponential
 * backoff on rate limits / overloads / timeouts, and mapping failures to AiExceptions.
 */
final class ProviderHttp
{
    private const array RETRYABLE_STATUSES = [408, 409, 429, 500, 502, 503, 504, 529];

    private const int MAX_RETRY_AFTER_SECONDS = 30;

    public function __construct(
        private string $providerName,
        private int $timeoutSeconds,
        private int $retries,
        private int $baseDelayMs,
    ) {}

    public function request(bool $streaming = false): PendingRequest
    {
        return Http::acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout($streaming ? $this->timeoutSeconds * 2 : $this->timeoutSeconds)
            ->withOptions(['stream' => $streaming])
            ->retry(
                $this->retries + 1,
                fn (int $attempt, mixed $exception): int => $this->delayFor($attempt, $exception),
                fn (Throwable $exception): bool => $this->shouldRetry($exception),
            );
    }

    /**
     * Run a request and translate transport and HTTP failures into AiExceptions.
     *
     * @param  Closure(): Response  $send
     *
     * @throws AiException
     */
    public function send(Closure $send): Response
    {
        try {
            return $send();
        } catch (RequestException $exception) {
            throw $this->fromResponse($exception->response, $exception);
        } catch (ConnectionException $exception) {
            $timedOut = str_contains(strtolower($exception->getMessage()), 'timed out');

            throw new AiUnavailableException("{$this->providerName} connection failed: {$exception->getMessage()}", $timedOut, $exception);
        }
    }

    public function fromResponse(Response $response, ?Throwable $previous = null): AiException
    {
        $detail = $this->providerName.' returned HTTP '.$response->status().': '.$this->errorMessage($response);

        return match (true) {
            $response->status() === 429 => new AiRateLimitedException($detail, $previous),
            in_array($response->status(), [401, 403], true) => new AiConfigurationException($detail, $previous),
            $response->status() === 408 => new AiUnavailableException($detail, true, $previous),
            $response->serverError() || $response->status() === 529 => new AiUnavailableException($detail, false, $previous),
            default => new AiResponseException($detail, $previous),
        };
    }

    private function shouldRetry(Throwable $exception): bool
    {
        if ($exception instanceof ConnectionException) {
            return true;
        }

        return $exception instanceof RequestException
            && in_array($exception->response->status(), self::RETRYABLE_STATUSES, true);
    }

    /**
     * Honour the provider's retry-after header when present, otherwise back off exponentially with jitter.
     */
    private function delayFor(int $attempt, mixed $exception): int
    {
        if ($exception instanceof RequestException) {
            $retryAfter = $exception->response->header('retry-after');

            if (is_numeric($retryAfter)) {
                return (int) min((float) $retryAfter, self::MAX_RETRY_AFTER_SECONDS) * 1000;
            }
        }

        $exponential = $this->baseDelayMs * (2 ** ($attempt - 1));

        return $exponential + random_int(0, (int) ($this->baseDelayMs / 2));
    }

    private function errorMessage(Response $response): string
    {
        $message = $response->json('error.message');

        return is_string($message) ? $message : mb_substr($response->body(), 0, 300);
    }
}
