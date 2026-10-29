<?php

namespace App\Actions\Branding;

use App\Services\Branding\BrandingService;
use App\Services\Branding\LogoStorage;
use Illuminate\Contracts\Session\Session;

class ResetBrandPreview
{
    public function __construct(
        private BrandingService $branding,
        private LogoStorage $logos,
        private Session $session,
    ) {}

    public function handle(): void
    {
        $this->logos->delete($this->branding->preview()['logo_path'] ?? null);

        $this->session->forget(BrandingService::PREVIEW_SESSION_KEY);
    }
}
