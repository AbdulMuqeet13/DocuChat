<?php

use App\Services\AI\CostEstimator;
use App\Services\AI\Data\TokenUsage;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config(['ai.pricing' => [
        'model-a' => ['input' => 3.00, 'output' => 15.00],
        'model-a-mini' => ['input' => 0.50, 'output' => 1.00],
    ]]);
});

it('prices input and output tokens per million', function () {
    expect((new CostEstimator)->estimate('model-a', new TokenUsage(2_000, 500)))->toBe(0.0135);
});

it('matches dated snapshots to the longest configured prefix', function () {
    expect((new CostEstimator)->estimate('model-a-mini-2026-05-01', new TokenUsage(1_000_000, 0)))->toBe(0.5);
});

it('records zero for models without pricing', function () {
    expect((new CostEstimator)->estimate('unknown-model', new TokenUsage(1_000, 1_000)))->toBe(0.0);
});
