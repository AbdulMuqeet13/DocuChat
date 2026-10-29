<?php

namespace App\Actions\Branding;

use App\Models\AppSetting;
use App\Models\User;
use App\Services\Branding\BrandingService;
use App\Services\Branding\BrandSettings;
use App\Services\Branding\LogoStorage;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\UploadedFile;

/**
 * Saves the installation brand for administrators. Non-admin users in demo mode
 * get a session-only preview so they can re-skin the app without affecting others.
 */
class UpdateBrandSettings
{
    public function __construct(
        private BrandingService $branding,
        private LogoStorage $logos,
        private Session $session,
    ) {}

    /**
     * @return bool Whether the brand was saved for everyone (false means a session preview was stored).
     */
    public function handle(User $user, BrandSettings $settings, ?UploadedFile $logo = null, bool $removeLogo = false): bool
    {
        if ($user->is_admin) {
            $this->saveForEveryone($settings, $logo, $removeLogo);

            return true;
        }

        $this->storePreview($settings, $logo, $removeLogo);

        return false;
    }

    private function saveForEveryone(BrandSettings $settings, ?UploadedFile $logo, bool $removeLogo): void
    {
        $setting = AppSetting::query()->firstOrNew();
        $logoPath = $setting->logo_path;

        if ($logo !== null) {
            $logoPath = $this->logos->replace($logo, 'branding', $logoPath);
        } elseif ($removeLogo) {
            $this->logos->delete($logoPath);
            $logoPath = null;
        }

        $setting->fill([
            'brand_name' => $settings->brandName,
            'primary_color' => $settings->primaryColor,
            'support_email' => $settings->supportEmail,
            'logo_path' => $logoPath,
        ])->save();

        $this->branding->forgetSaved();
    }

    private function storePreview(BrandSettings $settings, ?UploadedFile $logo, bool $removeLogo): void
    {
        $previous = $this->branding->preview();
        $logoPath = $previous['logo_path'] ?? null;
        $hideLogo = $previous['hide_logo'] ?? false;

        if ($logo !== null) {
            $logoPath = $this->logos->replace($logo, 'branding/previews', $logoPath);
            $hideLogo = false;
        } elseif ($removeLogo) {
            $this->logos->delete($logoPath);
            $logoPath = null;
            $hideLogo = true;
        }

        $this->session->put(BrandingService::PREVIEW_SESSION_KEY, [
            'brand_name' => $settings->brandName,
            'primary_color' => $settings->primaryColor,
            'support_email' => $settings->supportEmail,
            'logo_path' => $logoPath,
            'hide_logo' => $hideLogo,
        ]);
    }
}
