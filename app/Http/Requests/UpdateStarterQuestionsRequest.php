<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStarterQuestionsRequest extends FormRequest
{
    public const int MAX_QUESTIONS = 6;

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
            'questions' => ['present', 'array', 'max:'.self::MAX_QUESTIONS],
            'questions.*' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'questions.max' => 'Add up to :max suggested questions.',
            'questions.*.max' => 'Keep each question under :max characters.',
        ];
    }

    /**
     * @return list<string>
     */
    public function questions(): array
    {
        return array_values(array_map('strval', array_filter((array) $this->input('questions', []), 'is_string')));
    }
}
