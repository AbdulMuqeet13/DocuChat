<?php

namespace App\Http\Requests;

use App\Rules\HexColor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreWorkspaceRequest extends FormRequest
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
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['brand_color' => strtolower((string) $this->input('brand_color'))]);
    }
}
