<?php

namespace App\Http\Requests;

use App\Actions\Workspaces\WorkspaceSettings;
use App\Rules\HexColor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkspaceRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:80'],
            'brand_color' => ['required', 'string', new HexColor],
            'assistant_name' => ['required', 'string', 'max:60'],
            'welcome_message' => ['required', 'string', 'max:500'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'remove_logo' => ['boolean'],
        ];
    }

    public function settings(): WorkspaceSettings
    {
        return new WorkspaceSettings(
            name: $this->string('name')->toString(),
            brandColor: $this->string('brand_color')->toString(),
            assistantName: $this->string('assistant_name')->toString(),
            welcomeMessage: $this->string('welcome_message')->toString(),
        );
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['brand_color' => strtolower((string) $this->input('brand_color'))]);
    }
}
