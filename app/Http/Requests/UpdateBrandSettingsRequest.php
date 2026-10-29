<?php

namespace App\Http\Requests;

use App\Rules\HexColor;
use App\Services\Branding\BrandSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBrandSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'brand_name' => ['required', 'string', 'max:60'],
            'primary_color' => ['required', 'string', new HexColor],
            'support_email' => ['nullable', 'email', 'max:255'],
            // SVG is excluded on purpose: it can carry script and is served from our own origin.
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'remove_logo' => ['boolean'],
        ];
    }

    public function brandSettings(): BrandSettings
    {
        return new BrandSettings(
            brandName: $this->string('brand_name')->toString(),
            primaryColor: $this->string('primary_color')->toString(),
            supportEmail: $this->filled('support_email') ? $this->string('support_email')->toString() : null,
        );
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['primary_color' => strtolower((string) $this->input('primary_color'))]);
    }
}
