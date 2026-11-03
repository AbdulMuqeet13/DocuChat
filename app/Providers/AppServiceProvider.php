<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AI\AiManager;
use App\Services\Documents\Chunking\TextChunker;
use App\Services\VectorStore\MysqlJsonVectorStore;
use App\Services\VectorStore\VectorStore;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AiManager::class);
        $this->app->bind(VectorStore::class, MysqlJsonVectorStore::class);
        $this->app->bind(TextChunker::class, fn (): TextChunker => TextChunker::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureRateLimiting();
        $this->configureDevCommands();
        $this->configureErrorPages();
    }

    /**
     * Branded error pages for browser visits. JSON callers (the widget, fetch)
     * keep JSON errors, and 500s show the debug page while APP_DEBUG is on.
     */
    protected function configureErrorPages(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
            $status = $response->statusCode();

            if ($response->request->expectsJson() && ! $response->request->header('X-Inertia')) {
                return null;
            }

            if ($status === 419) {
                Inertia::flash('toast', ['type' => 'error', 'message' => 'Your session expired. Please try that again.']);

                return back();
            }

            if (in_array($status, [403, 404, 429, 503], true) || ($status >= 500 && ! config('app.debug'))) {
                return $response->render('errors/show', ['status' => $status])->withSharedData();
            }

            return null;
        });
    }

    /**
     * Processes started by `composer run dev`. The server needs --no-reload so it
     * honours PHP_CLI_SERVER_WORKERS (a streaming answer holds one worker), the
     * scheduler runs topic grouping locally, and the worker covers every queue.
     */
    protected function configureDevCommands(): void
    {
        DevCommands::artisan('serve --no-reload', 'server');
        DevCommands::artisan('schedule:work', 'scheduler');
        // Chat answers first, then document processing, then background labeling.
        DevCommands::artisan('queue:listen --queue=default,documents,low --tries=1 --timeout=0', 'queue');
    }

    /**
     * Chat questions cost money, so they are limited per user and, in demo mode, per IP too.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('demo-session', fn (Request $request): Limit => Limit::perHour((int) config('demo.limits.demo_sessions_per_ip_per_hour'))
            ->by('demo-session:'.$request->ip()));

        // Every upload costs embedding tokens, so delete-and-reupload loops are capped in demo mode.
        RateLimiter::for('documents', fn (Request $request): Limit => config('demo.enabled')
            ? Limit::perHour((int) config('demo.limits.document_uploads_per_hour'))->by('documents:'.$request->user()?->id)
            : Limit::perMinute(60)->by('documents:'.$request->user()?->id));

        RateLimiter::for('widget', function (Request $request): array {
            $tooMany = fn (): JsonResponse => response()->json([
                'message' => 'You are sending messages very quickly. Please wait a moment and try again.',
            ], 429);

            $perIp = config('demo.enabled')
                ? Limit::perHour((int) config('demo.limits.widget_messages_per_ip_per_hour'))
                : Limit::perMinute((int) config('widget.messages_per_ip_per_minute'));

            return [
                $perIp->by('widget-ip:'.$request->ip())->response($tooMany),
                Limit::perHour((int) config('widget.messages_per_workspace_per_hour'))
                    ->by('widget-workspace:'.$request->route('publicKey'))
                    ->response(fn (): JsonResponse => response()->json([
                        'message' => 'This assistant is very busy right now. Please try again later.',
                    ], 429)),
            ];
        });

        RateLimiter::for('chat', function (Request $request): array {
            $tooMany = fn (): JsonResponse => response()->json([
                'message' => 'You are asking questions very quickly. Please wait a moment and try again.',
            ], 429);

            if (! config('demo.enabled')) {
                return [Limit::perMinute(30)->by('chat-user:'.$request->user()?->id)->response($tooMany)];
            }

            return [
                Limit::perHour((int) config('demo.limits.chat_messages_per_hour'))
                    ->by('chat-user:'.$request->user()?->id)
                    ->response(fn (): JsonResponse => response()->json([
                        'message' => 'You have reached the demo limit of questions per hour. Please try again later.',
                    ], 429)),
                Limit::perHour((int) config('demo.limits.requests_per_ip_per_hour'))
                    ->by('chat-ip:'.$request->ip())
                    ->response($tooMany),
            ];
        });
    }

    /**
     * Administrators own the installation brand. In demo mode every visitor may
     * preview their own brand, which is stored in their session only.
     */
    protected function configureAuthorization(): void
    {
        Gate::define('manage-branding', fn (User $user): bool => $user->is_admin || config('demo.enabled'));
        Gate::define('view-ai-usage', fn (User $user): bool => $user->is_admin);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
