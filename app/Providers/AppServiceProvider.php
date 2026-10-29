<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AI\AiManager;
use App\Services\Documents\Chunking\TextChunker;
use App\Services\VectorStore\MysqlJsonVectorStore;
use App\Services\VectorStore\VectorStore;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
