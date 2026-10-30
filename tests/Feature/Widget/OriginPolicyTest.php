<?php

use App\Models\Workspace;
use App\Services\Widget\OriginPolicy;

it('decides which hosts may embed a workspace widget', function (?string $host, bool $allowed) {
    config(['app.url' => 'https://app.docuchat.test']);
    $workspace = Workspace::factory()->make(['allowed_domains' => ['northwind-legal.test', '*.bluepeak.test']]);

    expect((new OriginPolicy)->allows($workspace, $host))->toBe($allowed);
})->with([
    'exact domain' => ['northwind-legal.test', true],
    'www variant' => ['www.northwind-legal.test', true],
    'wildcard subdomain' => ['clinic.bluepeak.test', true],
    'wildcard base domain' => ['bluepeak.test', true],
    'the app itself (preview)' => ['app.docuchat.test', true],
    'other site' => ['evil.test', false],
    'lookalike suffix' => ['northwind-legal.test.evil.test', false],
    'subdomain of exact entry' => ['shop.northwind-legal.test', false],
    'no origin' => [null, false],
]);
