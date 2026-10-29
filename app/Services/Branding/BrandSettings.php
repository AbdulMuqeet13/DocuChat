<?php

namespace App\Services\Branding;

final readonly class BrandSettings
{
    public function __construct(
        public string $brandName,
        public string $primaryColor,
        public ?string $supportEmail,
    ) {}
}
