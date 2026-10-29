<?php

use App\Services\Branding\ColorContrast;

it('picks the more readable text color for a background', function (string $background, string $expected) {
    expect(ColorContrast::foregroundFor($background))->toBe($expected);
})->with([
    'dark indigo uses white' => ['#4f46e5', '#ffffff'],
    'black uses white' => ['#000000', '#ffffff'],
    'yellow uses dark' => ['#facc15', '#0f172a'],
    'white uses dark' => ['#ffffff', '#0f172a'],
    'invalid falls back to white' => ['not-a-color', '#ffffff'],
]);
