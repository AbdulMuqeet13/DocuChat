<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class WidgetMessageRequest extends FormRequest
{
    public const string VISITOR_ID_PATTERN = '/^[A-Za-z0-9_-]{16,64}$/';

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
            'content' => ['required', 'string', 'max:'.config('chat.max_question_length')],
            'visitor_id' => ['required', 'string', 'regex:'.self::VISITOR_ID_PATTERN],
            'conversation_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'content.required' => 'Type a question first.',
            'content.max' => 'Questions can be up to :max characters.',
        ];
    }
}
