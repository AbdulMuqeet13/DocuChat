<?php

namespace App\Services\Branding;

use App\Models\AppSetting;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Resolves the white-label brand used across the UI.
 *
 * In demo mode visitors may preview their own brand; the preview lives in their
 * session only, so other visitors keep seeing the saved brand.
 */
class BrandingService
{
    public const string CACHE_KEY = 'branding.saved';

    public const string PREVIEW_SESSION_KEY = 'branding.preview';

    public function __construct(private Session $session) {}

    public function current(): Brand
    {
        $saved = $this->saved();

        if (! config('demo.enabled')) {
            return $saved;
        }

        $preview = $this->preview();

        if ($preview === null) {
            return $saved;
        }

        return new Brand(
            name: $preview['brand_name'],
            primaryColor: $preview['primary_color'],
            logoUrl: match (true) {
                $preview['logo_path'] !== null => $this->logoUrl($preview['logo_path']),
                $preview['hide_logo'] => null,
                default => $saved->logoUrl,
            },
            supportEmail: $preview['support_email'] ?? $saved->supportEmail,
            isPreview: true,
        );
    }

    public function saved(): Brand
    {
        /** @var array{brand_name: string, primary_color: string, support_email: string|null, logo_path: string|null} $settings */
        $settings = Cache::rememberForever(self::CACHE_KEY, function (): array {
            $setting = AppSetting::query()->first();

            return $setting?->only(['brand_name', 'primary_color', 'support_email', 'logo_path']) ?? [
                ...config('branding.defaults'),
                'logo_path' => null,
            ];
        });

        return new Brand(
            name: $settings['brand_name'],
            primaryColor: $settings['primary_color'],
            logoUrl: $this->logoUrl($settings['logo_path']),
            supportEmail: $settings['support_email'],
        );
    }

    /**
     * @return array{brand_name: string, primary_color: string, support_email: string|null, logo_path: string|null, hide_logo: bool}|null
     */
    public function preview(): ?array
    {
        $preview = $this->session->get(self::PREVIEW_SESSION_KEY);

        if (! is_array($preview) || ! is_string($preview['brand_name'] ?? null) || ! is_string($preview['primary_color'] ?? null)) {
            return null;
        }

        return [
            'brand_name' => $preview['brand_name'],
            'primary_color' => $preview['primary_color'],
            'support_email' => is_string($preview['support_email'] ?? null) ? $preview['support_email'] : null,
            'logo_path' => is_string($preview['logo_path'] ?? null) ? $preview['logo_path'] : null,
            'hide_logo' => ($preview['hide_logo'] ?? false) === true,
        ];
    }

    public function forgetSaved(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function logoUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}
