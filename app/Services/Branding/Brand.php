<?php

namespace App\Services\Branding;

use Illuminate\Contracts\Support\Arrayable;

/**
 * @implements Arrayable<string, string|bool|null>
 */
final readonly class Brand implements Arrayable
{
    public function __construct(
        public string $name,
        public string $primaryColor,
        public ?string $logoUrl = null,
        public ?string $supportEmail = null,
        public bool $isPreview = false,
    ) {}

    /**
     * Pick black or white text so that content placed on the brand color stays readable.
     */
    public function foregroundColor(): string
    {
        return ColorContrast::foregroundFor($this->primaryColor);
    }

    /**
     * @return array{name: string, primaryColor: string, foregroundColor: string, logoUrl: string|null, supportEmail: string|null, isPreview: bool}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'primaryColor' => $this->primaryColor,
            'foregroundColor' => $this->foregroundColor(),
            'logoUrl' => $this->logoUrl,
            'supportEmail' => $this->supportEmail,
            'isPreview' => $this->isPreview,
        ];
    }
}
