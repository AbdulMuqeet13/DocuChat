<?php

use App\Services\AI\AiManager;
use App\Services\AI\Exceptions\AiConfigurationException;

it('reports healthy chat and embedding providers', function () {
    app(AiManager::class)->fake()->respondWith('OK');

    $this->artisan('ai:check')
        ->expectsOutputToContain('fake / fake-model replied "OK"')
        ->expectsOutputToContain('returned 64 dimensions')
        ->assertSuccessful();
});

it('fails when a provider is misconfigured', function () {
    app(AiManager::class)->fake()
        ->respondWith('OK')
        ->failEmbeddingsWith(new AiConfigurationException('OPENAI_API_KEY is not set.'));

    $this->artisan('ai:check')
        ->expectsOutputToContain('OPENAI_API_KEY is not set.')
        ->assertFailed();
});
